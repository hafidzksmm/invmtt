<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use App\Models\projek;
use App\Models\ws;
use App\Models\asetjual;
use App\Models\DoModel;
use App\Models\TrainingProvider;
use App\Models\TrainingCertificate;
use App\Models\AiDocument;

class TanyaMttController extends Controller
{
    private const MAX_RESULTS = 8;              // dikurangi dari 15 -> hemat token
    private const FUZZY_MIN_PERCENT = 55;        // ambang batas kemiripan string (0-100)
    private const TABLE_SCAN_LIMIT = 300;        // dikurangi dari 1000 -> hemat resource

    /**
     * ====================================================================
     * 🔒 KONTROL AKSES BERBASIS ROLE (RBAC)
     * ====================================================================
     * Ini SATU-SATUNYA sumber kebenaran soal modul mana yang boleh diakses
     * role mana. Mengikuti pola @if role check yang sudah ada di dashboard
     * (dashboard.blade.php):
     * - Workshop, Project: admin, superadmin, user (semua role)
     * - Selling Assets, DO/Project Files: admin, superadmin SAJA
     * - Training Certification: semua role (tidak ada @if role di blade)
     * - Activity Log: HANYA superadmin, dan TIDAK PERNAH diekspos lewat
     *   chat AI sama sekali (tidak ada tool untuk ini, sengaja).
     *
     * PENTING: peta akses ini dipakai untuk MEMBLOKIR data di level kode,
     * bukan cuma diminta lewat prompt ke AI. AI tidak bisa "dibujuk" untuk
     * bypass ini karena datanya memang tidak pernah ditarik dari DB kalau
     * role tidak berhak.
     */
    private const ROLE_MODULE_ACCESS = [
        'user' => [
            'workshop',
            'project',
            'training_certificate',
            'training_provider',
        ],
        'admin' => [
            'workshop',
            'project',
            'selling_assets',
            'do',
            'training_certificate',
            'training_provider',
        ],
        'superadmin' => [
            'workshop',
            'project',
            'selling_assets',
            'do',
            'training_certificate',
            'training_provider',
        ],
    ];

    /**
     * Modul yang TIDAK PERNAH diekspos lewat Tanya MTT untuk role manapun,
     * termasuk superadmin. Activity log berisi data sensitif (IP address,
     * histori perubahan data user lain) - ini bukan untuk chat AI, itu
     * fitur terpisah dengan halaman & audit trail sendiri di dashboard.
     */
    private const NEVER_EXPOSED_VIA_CHAT = ['activity_log'];

    /**
     * Role user yang sedang chat saat ini. Diisi sekali di awal chat(),
     * dipakai di semua method lain lewat $this->currentUserRole supaya
     * tidak perlu oper parameter role ke setiap method satu-satu.
     */
    private ?string $currentUserRole = null;

    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $userMessage = $request->input('message');
        $user = auth()->user();

        // Normalisasi: kalau role user entah kenapa tidak dikenal / null,
        // default ke role paling terbatas ('user') - fail-safe, bukan fail-open.
        $this->currentUserRole = in_array($user->role ?? null, array_keys(self::ROLE_MODULE_ACCESS), true)
            ? $user->role
            : 'user';

        // Dokumentasi cara/prosedur bersifat statis & kecil -> tidak perlu tool-calling.
        $featureHelpContext = $this->buildFeatureHelpContext($userMessage);

        // Kasih tau AI secara eksplisit modul apa yang boleh/tidak boleh diakses
        // role ini, supaya AI bisa jawab dengan sopan tanpa harus coba-coba
        // manggil tool yang memang sudah tidak ditawarkan.
        $accessNote = $this->buildAccessNoteForPrompt();

        $systemPrompt = <<<PROMPT
Kamu asisten AI dashboard invmtt (PT Media Touch Technology). Jawab singkat dan gunakan Bahasa Indonesia.

Untuk pertanyaan DATA (nama barang, nama orang, nomor DO, jumlah/total, dll), gunakan tools berikut:
- search_everything: untuk MENCARI/MENAMPILKAN barang tertentu (bukan untuk menghitung total).
- get_item_totals: HANYA untuk jumlah unit barang FISIK di Workshop/Project/Selling Assets
  (misal "jumlah kabel utp", "stok router"). TIDAK BERLAKU untuk Training Certificate, Training
  Provider, atau DO - itu bukan "barang" dengan varian qty, itu record/dokumen.
- get_summary_counts: untuk jumlah/total pada level MODUL/KATEGORI, misal "jumlah sertifikat",
  "total DO", "berapa provider training", "total project". WAJIB pakai ini untuk pertanyaan
  seperti itu, JANGAN pakai get_item_totals untuk sertifikat/DO/provider karena tool itu tidak
  mencakup data tersebut sama sekali dan akan selalu balik kosong.
- search_do atau search_certificates: untuk pencarian dengan filter spesifik (jika tersedia untuk role ini).

Saat menjawab hasil dari get_item_totals, gunakan angka grand_total_qty/total_qty apa adanya -
JANGAN menjumlahkan ulang manual dari breakdown, karena itu berpotensi salah hitung.

Untuk pertanyaan CARA/PROSEDUR/FITUR, JANGAN gunakan tools di atas. Jawab langsung
berdasarkan "Referensi fitur" di bawah ini kalau ada yang relevan.

Referensi fitur:
{$featureHelpContext}

{$accessNote}

Activity log / log aktivitas / audit trail TIDAK PERNAH bisa diakses lewat chat ini untuk
role manapun. Kalau user tanya soal itu, jawab bahwa fitur itu hanya tersedia di halaman
Activity Log dashboard (khusus superadmin), bukan lewat asisten AI ini.

PENTING - kata seperti "tim MTT", "PT MTT", "perusahaan kita", "kita", "di sini", "di sistem
ini" itu HANYA KONTEKS, BUKAN kriteria pencarian. Seluruh data di sistem ini memang milik satu
perusahaan (PT Media Touch Technology) - tidak ada data dari perusahaan/tim lain untuk
dibandingkan atau difilter. Kalau user menyebut kata-kata itu dalam pertanyaan (misal "jumlah
sertifikat tim MTT", "total project di perusahaan kita"), ABAIKAN kata-kata itu saat menentukan
query pencarian atau tool yang dipakai - perlakukan pertanyaannya SAMA PERSIS seperti tanpa kata
itu (misal "jumlah sertifikat tim MTT" = "jumlah sertifikat" saja). JANGAN memasukkan kata-kata
itu ke parameter query tool apapun, karena tidak akan pernah cocok dengan data apapun dan
menyebabkan hasil kosong secara salah.

ATURAN PALING PENTING - JANGAN PERNAH DILANGGAR:
Kalau hasil tool menunjukkan found:false, count:0, atau data kosong/tidak ditemukan, kamu
WAJIB bilang jujur ke user bahwa datanya tidak ditemukan/tidak ada. DILARANG KERAS membuat,
menaksir, atau mengarang angka sendiri dengan alasan apapun (termasuk supaya jawaban terdengar
membantu) - jawaban yang mengarang angka jauh lebih berbahaya daripada jawaban "tidak tahu".
Kalau kamu tidak yakin tool mana yang tepat, pertimbangkan pertanyaannya lagi berdasarkan
penjelasan tool di atas sebelum menjawab - jangan langsung menjawab dari asumsi/pengetahuan umum.
Kalau hasil kosong tapi pertanyaannya mengandung kata seperti disebut di atas ("tim MTT", dll),
curigai dulu apakah kata itu yang bikin query jadi gagal match - coba lagi tanpa kata itu sebelum
menyimpulkan datanya benar-benar tidak ada.

User: {$user->name} ({$this->currentUserRole}).
PROMPT;

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userMessage],
        ];

        try {
            $reply = $this->runConversationWithTools($messages);
            return response()->json(['reply' => $reply]);
        } catch (\Throwable $e) {
            Log::error('Groq API exception', ['message' => $e->getMessage()]);
            return response()->json([
                'reply' => 'Maaf, terjadi kesalahan saat menghubungi asisten AI.',
            ], 200);
        }
    }

    // ========================================================================
    // 🔒 RBAC HELPERS
    // ========================================================================

    /**
     * Modul apa saja yang boleh diakses role user yang sedang chat sekarang.
     */
    private function allowedModules(): array
    {
        return self::ROLE_MODULE_ACCESS[$this->currentUserRole] ?? [];
    }

    /**
     * Cek apakah role saat ini boleh akses modul tertentu. Ini yang dipanggil
     * berulang kali di berbagai method sebagai gerbang sebelum query ke DB.
     */
    private function canAccessModule(string $module): bool
    {
        if (in_array($module, self::NEVER_EXPOSED_VIA_CHAT, true)) {
            return false;
        }
        return in_array($module, $this->allowedModules(), true);
    }

    /**
     * Bangun teks penjelasan akses untuk disisipkan ke system prompt, supaya
     * AI tau modul mana yang tersedia/tidak untuk role ini dan bisa jawab
     * dengan sopan tanpa nyoba-nyoba manggil tool yang tidak ditawarkan.
     */
    private function buildAccessNoteForPrompt(): string
    {
        $moduleLabels = [
            'workshop' => 'Workshop (inventaris)',
            'project' => 'Project (inventory project)',
            'selling_assets' => 'Selling Assets',
            'do' => 'DO/Project Files (nomor DO, vendor, dll)',
            'training_certificate' => 'Training Certificate',
            'training_provider' => 'Training Provider',
        ];

        $allowed = $this->allowedModules();
        $notAllowed = array_diff(array_keys($moduleLabels), $allowed);

        $allowedText = implode(', ', array_map(fn ($m) => $moduleLabels[$m] ?? $m, $allowed));
        $notAllowedText = implode(', ', array_map(fn ($m) => $moduleLabels[$m] ?? $m, $notAllowed));

        $note = "Role user saat ini ({$this->currentUserRole}) HANYA punya akses ke modul: {$allowedText}.";

        if (!empty($notAllowedText)) {
            $note .= "\nRole ini TIDAK punya akses ke: {$notAllowedText}. "
                . "Kalau user tanya data dari modul yang tidak diakses, JANGAN mengarang atau "
                . "menyebutkan detail apapun dari modul itu - jawab dengan sopan bahwa data tersebut "
                . "memerlukan akses admin/superadmin, dan sarankan hubungi admin kalau memang perlu.";
        }

        return $note;
    }

    private function runConversationWithTools(array $messages): string
    {
        $tools = $this->toolDefinitions();
        $toolUseFailedRetries = 0;
        $maxToolUseFailedRetries = 2; // model kadang gagal format tool call, coba ulang dulu

        for ($round = 0; $round < 3; $round++) {
            $response = Http::withToken(config('services.groq.api_key'))
            ->timeout(45)
            ->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => config('services.groq.model'),
                'messages' => $messages,
                'tools' => $tools,
                'tool_choice' => 'auto',
                'parallel_tool_calls' => false,
                'temperature' => 0.3,
                'max_completion_tokens' => 1200,   // naik dari 450, dan pakai max_completion_tokens (nama param yg direkomendasikan Groq utk model baru)
                'reasoning_effort' => 'low',       // kurangi overhead "mikir" internal, cukup buat tool-calling simpel
            ]);

            Log::info('Groq rate limit status', [
                'status_code' => $response->status(),
                'remaining_requests' => $response->header('x-ratelimit-remaining-requests'),
                'limit_requests' => $response->header('x-ratelimit-limit-requests'),
                'remaining_tokens' => $response->header('x-ratelimit-remaining-tokens'),
                'limit_tokens' => $response->header('x-ratelimit-limit-tokens'),
                'reset_requests' => $response->header('x-ratelimit-reset-requests'),
                'reset_tokens' => $response->header('x-ratelimit-reset-tokens'),
            ]);

            if ($response->failed()) {
                $errorBody = $response->json();
                $errorCode = $errorBody['error']['code'] ?? null;

                Log::error('Groq API error', [
                    'body' => $response->body(),
                    'round' => $round,
                    'tool_use_failed_retries' => $toolUseFailedRetries,
                ]);

                if ($errorCode === 'rate_limit_exceeded') {
                    return 'Maaf, kuota AI harian sudah tercapai. Coba lagi dalam beberapa menit, atau hubungi admin untuk upgrade kapasitas.';
                }

                if ($errorCode === 'tool_use_failed') {
                    if ($toolUseFailedRetries < $maxToolUseFailedRetries) {
                        $toolUseFailedRetries++;
                        $round--;
                        usleep(300000);
                        continue;
                    }

                    $fallback = $this->askWithoutTools($messages);
                    if ($fallback !== null) {
                        return $fallback;
                    }

                    return 'Maaf, saya kesulitan memproses pertanyaan ini. Coba tanyakan dengan kalimat yang lebih sederhana, misalnya "cari kabel utp" atau "berapa jumlah project".';
                }

                return 'Maaf, asisten AI sedang gangguan. Coba lagi sebentar lagi.';
            }

            $message = $response->json('choices.0.message');
            $toolCalls = $message['tool_calls'] ?? null;

            Log::info('Groq response debug', [
                'has_tool_calls' => (bool) $toolCalls,
                'tool_calls' => $toolCalls,
                'content_preview' => substr($message['content'] ?? '', 0, 150),
            ]);

            if (!$toolCalls) {
                return $message['content'] ?? 'Maaf, tidak ada respon dari AI.';
            }

            $messages[] = [
                'role' => 'assistant',
                'content' => $message['content'] ?? null,
                'tool_calls' => $toolCalls,
            ];

            foreach ($toolCalls as $call) {
                $functionName = $call['function']['name'] ?? '';
                $arguments = json_decode($call['function']['arguments'] ?? '{}', true) ?? [];

                $result = $this->executeTool($functionName, $arguments);

                // Log hasil eksekusi tool APA ADANYA (angka asli dari query DB),
                // supaya bisa dibandingkan dengan yang akhirnya dijawab AI ke user.
                // Kalau angka di sini beda dengan yang dijawab AI -> AI-nya yang salah
                // (berhalusinasi/salah baca). Kalau angka di sini sendiri sudah salah
                // -> masalahnya di query/DB, bukan di AI.
                Log::info('Tool execution result', [
                    'tool' => $functionName,
                    'arguments' => $arguments,
                    'role' => $this->currentUserRole,
                    'db_connection' => config('database.default'),
                    'db_database' => config('database.connections.' . config('database.default') . '.database'),
                    'result' => $result,
                ]);

                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $call['id'],
                    'content' => json_encode($result),
                ];
            }
        }

        return 'Maaf, sistem terlalu banyak memproses permintaan ini. Coba pertanyaan yang lebih spesifik.';
    }

    /**
     * Fallback terakhir kalau tool-calling gagal terus (tool_use_failed berulang).
     */
    private function askWithoutTools(array $messages): ?string
    {
        try {
            $cleanMessages = array_values(array_filter($messages, function ($m) {
                return in_array($m['role'], ['system', 'user'], true);
            }));

            $response = Http::withToken(config('services.groq.api_key'))
            ->timeout(30)
            ->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => config('services.groq.model'),
                'messages' => $cleanMessages,
                'temperature' => 0.3,
                'max_completion_tokens' => 700,   // naik dari 300
                'reasoning_effort' => 'low',
            ]);

            if ($response->failed()) {
                Log::error('Groq fallback (no tools) juga gagal', ['body' => $response->body()]);
                return null;
            }

            $content = $response->json('choices.0.message.content');
            if (!$content) {
                return null;
            }

            return $content . "\n\n_(Catatan: jawaban ini tanpa akses data real-time karena sistem pencarian sedang gangguan. Coba tanya ulang beberapa saat lagi untuk hasil yang lebih akurat.)_";
        } catch (\Throwable $e) {
            Log::error('askWithoutTools exception', ['message' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 🔒 Tool list dibangun DINAMIS berdasarkan role. Tool yang rolenya tidak
     * berhak SAMA SEKALI TIDAK DITAWARKAN ke model - AI bahkan tidak tau
     * tool itu ada, jadi tidak mungkin "mencoba" memanggilnya untuk role ini.
     * Ini lapis pertama dari kontrol akses berlapis.
     */
    private function toolDefinitions(): array
    {
        $tools = [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'search_everything',
                    'description' => 'Cari kata kunci apa saja (nama barang, nama orang, lokasi, merk, dll) di modul yang tersedia untuk role user ini. Toleran terhadap typo. Gunakan ini sebagai pencarian utama kalau tidak yakin data ada di modul mana.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => ['type' => 'string', 'description' => 'Kata kunci pencarian, apa adanya dari pertanyaan user'],
                        ],
                        'required' => ['query'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'search_certificates',
                    'description' => 'Cari sertifikat training dengan filter spesifik (misal hanya yang expired).',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'holder_name' => ['type' => 'string'],
                            'title' => ['type' => 'string'],
                            'provider_name' => ['type' => 'string'],
                            'only_expired' => ['type' => 'boolean'],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_summary_counts',
                    'description' => 'Ambil ringkasan JUMLAH TOTAL RECORD per modul (Workshop, Project, Selling Assets, DO, Training Certificate, Training Provider) yang tersedia untuk role user ini. WAJIB pakai tool ini untuk pertanyaan seperti "jumlah sertifikat", "total DO", "berapa provider training", "total keseluruhan project" - yaitu pertanyaan jumlah pada level MODUL/KATEGORI (bukan jumlah unit suatu jenis barang tertentu, itu pakai get_item_totals).',
                    'parameters' => ['type' => 'object', 'properties' => new \stdClass()],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_item_totals',
                    'description' => 'Hitung TOTAL QUANTITY (jumlah unit) suatu jenis BARANG FISIK di modul Workshop/Project/Selling Assets SAJA (misal kabel, router, switch), dijumlahkan dari SEMUA variannya (beda panjang, custom vs pabrikan, beda merk, dll), LENGKAP dengan breakdown detail per varian. PENTING: tool ini TIDAK MENCAKUP Training Certificate, Training Provider, atau DO - untuk pertanyaan jumlah/total terkait itu, WAJIB pakai get_summary_counts (untuk total keseluruhan) atau search_certificates/search_do (untuk pencarian spesifik), BUKAN tool ini. Kalau ragu apakah sesuatu itu "barang fisik" atau bukan, dan tool ini mengembalikan hasil kosong/not found, JANGAN mencoba menjawab dengan angka karangan - sampaikan bahwa data tidak ditemukan.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'query' => ['type' => 'string', 'description' => 'Nama/jenis barang yang ditanyakan totalnya, misal "kabel utp"'],
                        ],
                        'required' => ['query'],
                    ],
                ],
            ],
        ];

        // Search knowledge base (ingested DB documents) - available to roles
        $tools[] = [
            'type' => 'function',
            'function' => [
                'name' => 'search_knowledge_base',
                'description' => 'Cari di knowledge base AI (dokumen yang diingest dari DB). Hanya mengembalikan ringkasan hasil dan sumbernya (module, id).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Kata kunci pencarian'],
                    ],
                    'required' => ['query'],
                ],
            ],
        ];

        // search_do HANYA ditawarkan kalau role saat ini punya akses ke modul 'do'.
        // Role 'user' tidak akan pernah lihat tool ini ada di daftar tools sama sekali.
        if ($this->canAccessModule('do')) {
            $tools[] = [
                'type' => 'function',
                'function' => [
                    'name' => 'search_do',
                    'description' => 'Cari DO dengan filter spesifik seperti tahun. Hanya tersedia untuk role admin/superadmin.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'nomor_do' => ['type' => 'string'],
                            'project' => ['type' => 'string'],
                            'vendor' => ['type' => 'string'],
                            'year' => ['type' => 'integer'],
                        ],
                    ],
                ],
            ];
        }

        return $tools;
    }

    /**
     * 🔒 Lapis kedua: cek ulang akses SEBELUM menjalankan tool, walaupun
     * tool yang tidak berhak seharusnya sudah tidak ditawarkan lewat
     * toolDefinitions(). Ini jaga-jaga kalau ada percobaan manipulasi
     * (misal riwayat percakapan yang dipalsukan berisi tool_calls untuk
     * search_do padahal tool itu tidak pernah ditawarkan ke role ini).
     */
    private function executeTool(string $name, array $args): array
    {
        if ($name === 'search_do' && !$this->canAccessModule('do')) {
            Log::warning('Percobaan akses search_do oleh role tanpa izin', [
                'role' => $this->currentUserRole,
            ]);
            return $this->accessDeniedResult();
        }

        return match ($name) {
            'search_everything'       => $this->searchEverything($args['query'] ?? ''),
            'search_certificates'     => $this->searchCertificates($args),
            'search_do'               => $this->searchDo($args),
            'get_summary_counts'      => $this->getSummaryCounts(),
            'get_item_totals'         => $this->getItemTotals($args['query'] ?? ''),
            'search_knowledge_base'   => $this->searchKnowledgeBase($args['query'] ?? ''),
            default => ['error' => 'Tool tidak dikenal'],
        };
    }

    private function accessDeniedResult(): array
    {
        return [
            'access_denied' => true,
            'message' => 'Data ini hanya bisa diakses oleh role admin atau superadmin. Sampaikan ini ke user dengan sopan, jangan sebutkan detail data apapun.',
        ];
    }

    /**
     * Hitung total quantity suatu jenis barang, dijumlahkan dari SEMUA variannya
     * yang cocok, dijumlahkan di PHP/DB - bukan diserahkan ke AI untuk dihitung
     * manual. Matching pakai preciseWordMatch() (bukan fuzzyFilter biasa) supaya
     * presisi, karena satu item nyasar langsung bikin total salah.
     *
     * 🔒 Lapis ketiga & keempat: tabel 'selling_assets' di-skip TOTAL dari loop
     * kalau role tidak berhak - datanya tidak pernah ditarik dari DB sama sekali
     * untuk role ini, bukan cuma disembunyikan setelah ditarik.
     */
    private function getItemTotals(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['error' => 'Kata kunci kosong'];
        }

        $tableConfigs = [
            'workshop' => [
                'model' => ws::class,
                'match_fields' => ['nama_barang', 'merk', 'pn', 'sn'],
                'qty_field' => 'qty',
                'detail_fields' => ['nama_barang', 'merk', 'pn', 'sn', 'deskripsi', 'dimensi', 'lokasi'],
            ],
            'project' => [
                'model' => projek::class,
                'match_fields' => ['nama_barang', 'merk', 'pn', 'jenis', 'tipe'],
                'qty_field' => 'jumlah',
                'detail_fields' => ['nama_barang', 'merk', 'pn', 'jenis', 'tipe', 'ukuran', 'lokasi'],
            ],
            'selling_assets' => [
                'model' => asetjual::class,
                'match_fields' => ['nama_barang', 'merk', 'tipe', 'jenis', 'pn', 'sn'],
                'qty_field' => 'qty',
                'detail_fields' => ['nama_barang', 'merk', 'tipe', 'jenis', 'ukuran', 'pn', 'sn', 'lokasi'],
            ],
        ];

        $modules = [];
        $grandTotalQty = 0;
        $skippedForAccess = [];

        foreach ($tableConfigs as $moduleKey => $config) {
            // 🔒 Skip TOTAL kalau role tidak berhak - query ke DB tidak pernah dijalankan.
            if (!$this->canAccessModule($moduleKey)) {
                $skippedForAccess[] = $moduleKey;
                continue;
            }

            $items = $config['model']::limit(self::TABLE_SCAN_LIMIT)->get();

            $matches = $items->filter(function ($item) use ($query, $config) {
                $values = [];
                foreach ($config['match_fields'] as $field) {
                    $values[] = $item->{$field} ?? null;
                }
                return $this->preciseWordMatch($query, $values);
            })->values();

            if ($matches->isEmpty()) {
                continue;
            }

            $qtyField = $config['qty_field'];

            $totalQty = $matches->sum(fn ($item) => (float) ($item->{$qtyField} ?? 0));
            $jumlahVarian = $matches->count();

            $modules[$moduleKey] = [
                'total_qty' => $totalQty,
                'jumlah_varian_cocok' => $jumlahVarian,
                'breakdown' => $matches->map(function ($item) use ($config, $qtyField) {
                    $detail = [];
                    foreach ($config['detail_fields'] as $field) {
                        $value = $item->{$field} ?? null;
                        $detail[$field] = $field === 'deskripsi' ? $this->truncateText($value) : $value;
                    }
                    $detail['qty'] = $item->{$qtyField};
                    return $detail;
                })->values()->toArray(),
            ];

            $grandTotalQty += $totalQty;
        }

        if (empty($modules)) {
            return [
                'found' => false,
                'message' => 'Tidak ada barang yang cocok dengan kata kunci ini di modul Workshop/Project/Selling Assets. '
                    . 'PENTING: tool ini hanya mencakup barang fisik di 3 modul itu. Kalau yang ditanyakan user '
                    . 'sebenarnya soal Training Certificate, Training Provider, atau DO, JANGAN mengarang angka - '
                    . 'panggil ulang dengan tool get_summary_counts atau search_certificates/search_do yang sesuai. '
                    . 'Kalau memang benar-benar tidak ada datanya di modul manapun, sampaikan jujur ke user.',
            ];
        }

        $result = [
            'found' => true,
            'grand_total_qty' => $grandTotalQty,
            'per_modul' => $modules,
            'catatan' => 'total_qty dan grand_total_qty sudah dijumlahkan otomatis oleh sistem dari SEMUA varian yang cocok (tidak terpotong). Gunakan angka ini apa adanya, jangan hitung ulang manual.',
        ];

        if (!empty($skippedForAccess)) {
            $result['catatan_akses'] = 'Beberapa modul tidak disertakan dalam pencarian ini karena role saat ini tidak memiliki akses.';
        }

        return $result;
    }

    /**
     * Pencarian universal dengan fuzzy matching, HANYA di modul yang boleh
     * diakses role ini. Modul yang tidak berhak di-skip TOTAL dari loop -
     * tidak pernah query ke DB, apalagi masuk ke hasil.
     */
    private function searchEverything(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['error' => 'Kata kunci kosong'];
        }

        $results = [];

        // --- Workshop ---
        if ($this->canAccessModule('workshop')) {
            $wsItems = ws::limit(self::TABLE_SCAN_LIMIT)->get();
            $wsMatches = $this->fuzzyFilter($wsItems, $query, ['nama_barang', 'merk', 'lokasi', 'pn', 'sn', 'deskripsi']);
            if ($wsMatches->isNotEmpty()) {
                $results['workshop'] = $wsMatches->map(fn ($w) => [
                    'nama_barang' => $w->nama_barang, 'merk' => $w->merk,
                    'pn' => $w->pn, 'sn' => $w->sn,
                    'deskripsi' => $this->truncateText($w->deskripsi), 'dimensi' => $w->dimensi,
                    'qty' => $w->qty, 'lokasi' => $w->lokasi,
                ])->values()->toArray();
            }
        }

        // --- Project ---
        if ($this->canAccessModule('project')) {
            $projekItems = projek::limit(self::TABLE_SCAN_LIMIT)->get();
            $projekMatches = $this->fuzzyFilter($projekItems, $query, ['nama_barang', 'merk', 'lokasi', 'pn', 'jenis', 'tipe']);
            if ($projekMatches->isNotEmpty()) {
                $results['project'] = $projekMatches->map(fn ($p) => [
                    'nama_barang' => $p->nama_barang, 'merk' => $p->merk,
                    'jenis' => $p->jenis, 'tipe' => $p->tipe, 'ukuran' => $p->ukuran,
                    'lokasi' => $p->lokasi, 'jumlah' => $p->jumlah,
                ])->values()->toArray();
            }
        }

        // --- Selling Assets (admin/superadmin saja) ---
        if ($this->canAccessModule('selling_assets')) {
            $asetItems = asetjual::limit(self::TABLE_SCAN_LIMIT)->get();
            $asetMatches = $this->fuzzyFilter($asetItems, $query, ['nama_barang', 'merk', 'tipe', 'lokasi', 'jenis', 'pn', 'sn']);
            if ($asetMatches->isNotEmpty()) {
                $results['selling_assets'] = $asetMatches->map(fn ($a) => [
                    'nama_barang' => $a->nama_barang, 'merk' => $a->merk,
                    'jenis' => $a->jenis, 'tipe' => $a->tipe, 'ukuran' => $a->ukuran,
                    'pn' => $a->pn, 'sn' => $a->sn,
                    'qty' => $a->qty, 'lokasi' => $a->lokasi,
                ])->values()->toArray();
            }
        }

        // --- DO (admin/superadmin saja) ---
        if ($this->canAccessModule('do')) {
            $doItems = DoModel::limit(self::TABLE_SCAN_LIMIT)->get();
            $doMatches = $this->fuzzyFilter($doItems, $query, ['project', 'vendor', 'nomor_do']);
            if ($doMatches->isNotEmpty()) {
                $results['do'] = $doMatches->map(fn ($d) => [
                    'project' => $d->project, 'vendor' => $d->vendor,
                    'nomor_do' => $d->nomor_do, 'year' => $d->year,
                ])->values()->toArray();
            }
        }

        // --- Training Certificate ---
        if ($this->canAccessModule('training_certificate')) {
            $certItems = TrainingCertificate::with('provider')->limit(self::TABLE_SCAN_LIMIT)->get();
            $certMatches = $this->fuzzyFilter($certItems, $query, ['title', 'holder_name']);
            if ($certMatches->isNotEmpty()) {
                $results['training_certificate'] = $certMatches->map(fn ($c) => [
                    'title' => $c->title, 'holder_name' => $c->holder_name,
                    'provider' => $c->provider->name ?? null,
                    'issued_date' => $c->issued_date, 'expired_date' => $c->expired_date,
                    'note' => $this->truncateText($c->note),
                ])->values()->toArray();
            }
        }

        // --- Training Provider ---
        if ($this->canAccessModule('training_provider')) {
            $providerItems = TrainingProvider::limit(self::TABLE_SCAN_LIMIT)->get();
            $providerMatches = $this->fuzzyFilter($providerItems, $query, ['name']);
            if ($providerMatches->isNotEmpty()) {
                $results['training_provider'] = $providerMatches->map(fn ($p) => [
                    'name' => $p->name,
                ])->values()->toArray();
            }
        }

        if (empty($results)) {
            return [
                'found' => false,
                'message' => 'Tidak ada data yang cocok dengan kata kunci ini di modul yang tersedia untuk role ini.',
            ];
        }

        return [
            'found' => true,
            'modules_matched' => array_keys($results),
            'results' => $results,
        ];
    }

    /**
     * Cari di knowledge base (ai_documents) yang diingest dari DB.
     * Hanya mengembalikan ringkasan dan sumbernya, dan mematuhi RBAC.
     */
    private function searchKnowledgeBase(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['error' => 'Kata kunci kosong'];
        }

        $allowedModules = $this->allowedModules();
        if (empty($allowedModules)) {
            return ['found' => false, 'message' => 'Role saat ini tidak memiliki modul yang diizinkan.'];
        }

        $results = AiDocument::whereIn('source_table', $allowedModules)
            ->where('content', 'like', '%' . $query . '%')
            ->limit(self::MAX_RESULTS)
            ->get();

        if ($results->isEmpty()) {
            return ['found' => false, 'message' => 'Tidak ada dokumen yang cocok di knowledge base.'];
        }

        return [
            'found' => true,
            'count' => $results->count(),
            'items' => $results->map(fn ($d) => [
                'title' => $d->title,
                'snippet' => $this->truncateText($d->content, 300),
                'source_table' => $d->source_table,
                'source_id' => $d->source_id,
            ])->toArray(),
        ];
    }


    /**
     * Matching ketat berbasis KATA UTUH - dipakai khusus untuk agregasi (getItemTotals)
     * dimana satu item nyasar masuk hitungan langsung bikin total salah.
     */
    private function preciseWordMatch(string $term, array $values): bool
    {
        $termWords = array_filter(preg_split('/\s+/', mb_strtolower(trim($term))), fn ($w) => $w !== '');
        if (empty($termWords)) {
            return false;
        }

        $valueWords = [];
        foreach ($values as $v) {
            if (!$v) continue;
            $valueWords = array_merge($valueWords, preg_split('/\s+/', mb_strtolower((string) $v)));
        }
        $valueWords = array_filter($valueWords, fn ($w) => $w !== '');

        if (empty($valueWords)) {
            return false;
        }

        foreach ($termWords as $tw) {
            $wordFound = false;
            foreach ($valueWords as $vw) {
                if ($vw === $tw) {
                    $wordFound = true;
                    break;
                }
                similar_text($tw, $vw, $percent);
                if ($percent >= 85) {
                    $wordFound = true;
                    break;
                }
            }
            if (!$wordFound) {
                return false;
            }
        }

        return true;
    }

    /**
     * Filter koleksi berdasarkan kemiripan string (fuzzy), toleran typo.
     */
    private function fuzzyFilter(Collection $items, string $term, array $fields, int $limit = self::MAX_RESULTS): Collection
    {
        $term = mb_strtolower(trim($term));
        if ($term === '') {
            return collect();
        }

        $scored = $items->map(function ($item) use ($term, $fields) {
            $bestScore = 0;

            foreach ($fields as $field) {
                $value = $item->{$field} ?? null;
                if (!$value) continue;

                $value = mb_strtolower((string) $value);

                if (str_contains($value, $term) || str_contains($term, $value)) {
                    $bestScore = max($bestScore, 90);
                    continue;
                }

                $words = preg_split('/\s+/', $value);
                $words[] = $value;

                foreach ($words as $word) {
                    if ($word === '') continue;
                    similar_text($term, $word, $percent);
                    $bestScore = max($bestScore, $percent);
                }
            }

            return ['item' => $item, 'score' => $bestScore];
        });

        return $scored
            ->filter(fn ($x) => $x['score'] >= self::FUZZY_MIN_PERCENT)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('item')
            ->values();
    }

    /**
     * 🔒 Training terbuka untuk semua role saat ini, tapi tetap digerbang
     * lewat canAccessModule() untuk konsistensi & jaga-jaga kalau kebijakan
     * akses training berubah di masa depan (misal jadi admin-only).
     */
    private function searchCertificates(array $args): array
    {
        if (!$this->canAccessModule('training_certificate')) {
            return $this->accessDeniedResult();
        }

        $query = TrainingCertificate::with('provider');

        if (!empty($args['holder_name'])) {
            $query->where('holder_name', 'like', '%' . $args['holder_name'] . '%');
        }
        if (!empty($args['title'])) {
            $query->where('title', 'like', '%' . $args['title'] . '%');
        }
        if (!empty($args['provider_name'])) {
            $query->whereHas('provider', function ($q) use ($args) {
                $q->where('name', 'like', '%' . $args['provider_name'] . '%');
            });
        }
        if (!empty($args['only_expired'])) {
            $query->whereNotNull('expired_date')->where('expired_date', '<', now());
        }

        $results = $query->limit(self::MAX_RESULTS)->get();

        if ($results->isEmpty() && !empty($args['holder_name'])) {
            $all = TrainingCertificate::with('provider')->limit(self::TABLE_SCAN_LIMIT)->get();
            $results = $this->fuzzyFilter($all, $args['holder_name'], ['holder_name', 'title']);
        }

        return [
            'count' => $results->count(),
            'items' => $results->map(fn ($c) => [
                'title' => $c->title,
                'holder_name' => $c->holder_name,
                'provider' => $c->provider->name ?? null,
                'issued_date' => $c->issued_date,
                'expired_date' => $c->expired_date,
            ])->toArray(),
        ];
    }

    /**
     * 🔒 Lapis ketiga khusus DO: dicek ulang di dalam method ini juga,
     * walaupun sudah digerbang di toolDefinitions() (tidak ditawarkan)
     * dan executeTool() (dicek sebelum dipanggil). Kalau method ini
     * SAMPAI terpanggil untuk role yang tidak berhak, query ke DB tetap
     * tidak akan pernah dijalankan.
     */
    private function searchDo(array $args): array
    {
        if (!$this->canAccessModule('do')) {
            Log::warning('Percobaan akses searchDo() oleh role tanpa izin', [
                'role' => $this->currentUserRole,
            ]);
            return $this->accessDeniedResult();
        }

        $query = DoModel::query();

        if (!empty($args['nomor_do'])) {
            $query->where('nomor_do', 'like', '%' . $args['nomor_do'] . '%');
        }
        if (!empty($args['project'])) {
            $query->where('project', 'like', '%' . $args['project'] . '%');
        }
        if (!empty($args['vendor'])) {
            $query->where('vendor', 'like', '%' . $args['vendor'] . '%');
        }
        if (!empty($args['year'])) {
            $query->where('year', $args['year']);
        }

        $results = $query->limit(self::MAX_RESULTS)->get();

        if ($results->isEmpty() && !empty($args['project'])) {
            $all = DoModel::limit(self::TABLE_SCAN_LIMIT)->get();
            $results = $this->fuzzyFilter($all, $args['project'], ['project', 'vendor', 'nomor_do']);
        }

        return [
            'count' => $results->count(),
            'items' => $results->map(fn ($d) => [
                'project' => $d->project,
                'vendor' => $d->vendor,
                'nomor_do' => $d->nomor_do,
                'year' => $d->year,
            ])->toArray(),
        ];
    }

    /**
     * 🔒 Ringkasan jumlah HANYA untuk modul yang boleh diakses role ini.
     * Role 'user' tidak akan pernah lihat do_total atau asset_jual_total
     * sama sekali di response - bahkan sekadar ANGKA totalnya pun tidak
     * bocor, bukan cuma detail datanya.
     */
    private function getSummaryCounts(): array
    {
        $counts = [];

        if ($this->canAccessModule('workshop')) {
            $counts['workshop_total'] = ws::count();
        }
        if ($this->canAccessModule('project')) {
            $counts['project_total'] = projek::count();
        }
        if ($this->canAccessModule('selling_assets')) {
            $counts['asset_jual_total'] = asetjual::count();
        }
        if ($this->canAccessModule('do')) {
            $counts['do_total'] = DoModel::count();
        }
        if ($this->canAccessModule('training_provider')) {
            $counts['training_provider_total'] = TrainingProvider::count();
        }
        if ($this->canAccessModule('training_certificate')) {
            $counts['training_certificate_total'] = TrainingCertificate::count();
            $counts['certificate_expired_total'] = TrainingCertificate::whereNotNull('expired_date')
                ->where('expired_date', '<', now())->count();
            $counts['certificate_expiring_30_days'] = TrainingCertificate::whereNotNull('expired_date')
                ->whereBetween('expired_date', [now(), now()->addDays(30)])->count();
        }

        return $counts;
    }

    /**
     * Knowledge base statis untuk pertanyaan "cara/prosedur" fitur sistem.
     * Dipanggil LANGSUNG dari PHP (bukan lewat tool-calling AI).
     *
     * PENTING: Sesuaikan/lengkapi isi $docs di bawah ini dengan detail flow
     * yang sebenarnya di sistemmu.
     */
    private function buildFeatureHelpContext(string $message): string
    {
        $msg = mb_strtolower($message);

        $docs = [
            [
                'keywords' => ['hapus data do', 'hapus do', 'delete do', 'approval hapus', 'ajukan hapus', 'hapus bast'],
                'title' => 'Cara Ajukan Approval Hapus Data DO/BAST',
                'content' => 'Untuk menghapus data DO atau BAST, user biasa tidak bisa menghapus langsung. '
                    . 'Ajukan permintaan hapus dari halaman detail DO/BAST dengan klik tombol "Ajukan Hapus". '
                    . 'Permintaan akan masuk ke menu "Notifikasi" milik superadmin/approver untuk disetujui. '
                    . 'Setelah disetujui, data baru akan terhapus dari sistem.',
            ],
            [
                'keywords' => ['upload foto', 'foto instalasi', 'foto delivery', 'galeri foto', 'lightbox'],
                'title' => 'Cara Upload/Lihat Foto Delivery & Installation',
                'content' => 'Foto delivery dan installation bisa diunggah dari halaman detail project/DO terkait. '
                    . 'Untuk melihat, klik thumbnail foto untuk membuka galeri lightbox yang bisa di-scroll.',
            ],
            [
                'keywords' => ['role', 'akses', 'hak akses', 'superadmin', 'perbedaan role'],
                'title' => 'Perbedaan Role User (Superadmin/Admin/User)',
                'content' => 'Superadmin: akses penuh termasuk approval hapus data, register user, dan activity log. '
                    . 'Admin: bisa kelola Workshop, Project, Selling Assets, dan DO. '
                    . 'User: akses terbatas ke Workshop, Project, dan Training Certification saja - '
                    . 'tidak bisa akses data Selling Assets, DO, atau Activity Log.',
            ],
            [
                'keywords' => ['tanya mtt', 'asisten ai', 'chatbot', 'ai dashboard'],
                'title' => 'Apa itu Tanya MTT',
                'content' => 'Tanya MTT adalah asisten AI di dashboard invmtt yang bisa membantu mencari data '
                    . 'inventory, status project, jumlah item, dan menjelaskan cara pakai fitur di sistem ini. '
                    . 'Akses data yang ditampilkan menyesuaikan role login masing-masing user.',
            ],
            [
                'keywords' => ['activity log', 'log aktivitas', 'audit trail', 'riwayat perubahan'],
                'title' => 'Activity Log',
                'content' => 'Activity Log berisi riwayat perubahan data (siapa mengubah apa, kapan, dari mana) '
                    . 'dan hanya bisa dilihat oleh superadmin lewat halaman Activity Log di dashboard, '
                    . 'bukan lewat Tanya MTT.',
            ],
            // Tambahkan entry lain di sini sesuai fitur yang ada...
        ];

        $matched = [];
        foreach ($docs as $doc) {
            if ($this->hasAny($msg, $doc['keywords'])) {
                $matched[] = "- {$doc['title']}: {$doc['content']}";
            }
        }

        if (empty($matched)) {
            return '(Tidak ada referensi fitur yang cocok untuk pertanyaan ini.)';
        }

        return implode("\n", $matched);
    }

    /**
     * Potong teks bebas (deskripsi, note, dll) supaya hemat token.
     */
    private function truncateText(?string $text, int $maxLength = 150): ?string
    {
        if (!$text) {
            return $text;
        }
        return mb_strlen($text) > $maxLength
            ? mb_substr($text, 0, $maxLength) . '...'
            : $text;
    }

    private function hasAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }
        return false;
    }
}