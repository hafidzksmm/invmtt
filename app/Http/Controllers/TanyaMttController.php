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

class TanyaMttController extends Controller
{
    private const MAX_RESULTS = 8;              // dikurangi dari 15 -> hemat token
    private const FUZZY_MIN_PERCENT = 55;        // ambang batas kemiripan string (0-100)
    private const TABLE_SCAN_LIMIT = 300;        // dikurangi dari 1000 -> hemat resource

    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $userMessage = $request->input('message');
        $user = auth()->user();

        // Dokumentasi cara/prosedur bersifat statis & kecil -> tidak perlu tool-calling.
        // Deteksi keyword di PHP (deterministik, tidak bisa gagal), lalu suntik langsung
        // ke system prompt. Ini menghilangkan risiko tool_use_failed untuk pertanyaan
        // non-data, mengikuti pola buildContext() yang dulu terbukti stabil.
        $featureHelpContext = $this->buildFeatureHelpContext($userMessage);

        $systemPrompt = <<<PROMPT
Kamu asisten AI dashboard invmtt (PT Media Touch Technology). Jawab singkat dan gunakan Bahasa Indonesia.

Untuk pertanyaan DATA (nama barang, nama orang, nomor DO, jumlah/total, dll), gunakan tools berikut:
- search_everything: untuk MENCARI/MENAMPILKAN barang tertentu (bukan untuk menghitung total).
- get_item_totals: untuk pertanyaan "berapa jumlah/total/stok [nama barang]" yang punya banyak varian
  (beda panjang, custom vs pabrikan, beda merk, dll). WAJIB pakai tool ini untuk pertanyaan
  total/jumlah suatu jenis barang, JANGAN pakai search_everything untuk ini karena hasilnya
  tidak lengkap dan tidak terjumlahkan.
- get_summary_counts: untuk ringkasan jumlah total SEMUA data per modul (bukan per jenis barang).
- search_do atau search_certificates: untuk pencarian dengan filter spesifik.

Saat menjawab hasil dari get_item_totals, gunakan angka grand_total_qty/total_qty apa adanya -
JANGAN menjumlahkan ulang manual dari breakdown, karena itu berpotensi salah hitung.

Untuk pertanyaan CARA/PROSEDUR/FITUR, JANGAN gunakan tools di atas. Jawab langsung
berdasarkan "Referensi fitur" di bawah ini kalau ada yang relevan.

Referensi fitur:
{$featureHelpContext}

Jika hasil pencarian data benar-benar kosong, atau referensi fitur di atas tidak relevan
dengan pertanyaan, katakan jujur dan minta detail tambahan ke user. Jangan mengarang data.

User: {$user->name} ({$user->role}).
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
                    'parallel_tool_calls' => false, // 1 tool per giliran -> mengurangi tool_use_failed
                    'temperature' => 0.3,
                    'max_tokens' => 450, // dikurangi dari 700 -> hemat token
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
                    // Model gagal membentuk format tool call yang valid.
                    // Ini biasanya glitch sesaat, bukan berarti pertanyaan salah -> coba ulang dulu.
                    if ($toolUseFailedRetries < $maxToolUseFailedRetries) {
                        $toolUseFailedRetries++;
                        $round--; // jangan hitung sebagai round biasa, ulangi request yang sama
                        usleep(300000); // jeda 300ms sebelum retry
                        continue;
                    }

                    // Sudah dicoba beberapa kali tetap gagal -> fallback tanpa tools,
                    // biar user tetap dapat balasan (walau tanpa data spesifik) daripada dead-end.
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
     * Kirim ulang pertanyaan TANPA tools, supaya model minimal masih bisa merespons
     * secara umum (tanpa akses data real-time) daripada user cuma dapat pesan error.
     */
    private function askWithoutTools(array $messages): ?string
    {
        try {
            // Buang riwayat tool_calls/tool result yang gagal, sisakan system + user asli
            $cleanMessages = array_values(array_filter($messages, function ($m) {
                return in_array($m['role'], ['system', 'user'], true);
            }));

            $response = Http::withToken(config('services.groq.api_key'))
                ->timeout(30)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => config('services.groq.model'),
                    'messages' => $cleanMessages,
                    'temperature' => 0.3,
                    'max_tokens' => 300,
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

    private function toolDefinitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'search_everything',
                    'description' => 'Cari kata kunci apa saja (nama barang, nama orang, lokasi, merk, dll) di SEMUA modul sekaligus (Workshop, Project, Selling Assets, DO, Training Certificate/Provider). Toleran terhadap typo. Gunakan ini sebagai pencarian utama kalau tidak yakin data ada di modul mana.',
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
                    'name' => 'search_do',
                    'description' => 'Cari DO dengan filter spesifik seperti tahun.',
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
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_summary_counts',
                    'description' => 'Ambil ringkasan jumlah total data di semua modul.',
                    'parameters' => ['type' => 'object', 'properties' => new \stdClass()],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_item_totals',
                    'description' => 'Hitung TOTAL QUANTITY (jumlah unit) suatu jenis barang, dijumlahkan dari SEMUA variannya (beda panjang, custom vs pabrikan, beda merk, dll), LENGKAP dengan breakdown detail per varian (nama, merk, PN/SN/tipe, lokasi, qty masing-masing). Gunakan ini untuk pertanyaan "berapa jumlah/total/stok [nama barang]" ATAU saat user minta detail/rincian suatu jenis barang (merk apa saja, dimana lokasinya, dll). WAJIB pakai tool ini untuk pertanyaan total/jumlah, JANGAN pakai search_everything karena hasilnya tidak terjumlahkan dan bisa tidak akurat.',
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
    }

    private function executeTool(string $name, array $args): array
    {
        return match ($name) {
            'search_everything'   => $this->searchEverything($args['query'] ?? ''),
            'search_certificates' => $this->searchCertificates($args),
            'search_do'           => $this->searchDo($args),
            'get_summary_counts'  => $this->getSummaryCounts(),
            'get_item_totals'     => $this->getItemTotals($args['query'] ?? ''),
            default => ['error' => 'Tool tidak dikenal'],
        };
    }

    /**
    /**
     * Hitung total quantity suatu jenis barang, dijumlahkan dari SEMUA variannya
     * yang cocok (tidak dipotong ke MAX_RESULTS seperti searchEverything), dan
     * penjumlahannya dilakukan di PHP/DB - bukan diserahkan ke AI untuk dihitung
     * manual dari daftar mentah. Ini yang bikin angka akurat.
     *
     * Matching di sini SENGAJA lebih ketat daripada fuzzyFilter() biasa (yang
     * dipakai search_everything) karena di sini presisi lebih penting daripada
     * toleransi typo - salah satu item nyasar masuk hitungan langsung bikin
     * TOTAL-nya salah, beda dengan pencarian biasa yang hasilnya dilihat manual
     * oleh user.
     */
    private function getItemTotals(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['error' => 'Kata kunci kosong'];
        }

        // Definisi tabel yang punya field quantity, field untuk matching nama,
        // dan field detail tambahan (merk, pn/sn, lokasi) untuk breakdown lengkap.
        $tableConfigs = [
            'workshop' => [
                'model' => ws::class,
                'match_fields' => ['nama_barang', 'merk', 'pn', 'sn'],
                'qty_field' => 'qty',
                'detail_fields' => ['nama_barang', 'merk', 'pn', 'sn', 'lokasi'],
            ],
            'project' => [
                'model' => projek::class,
                'match_fields' => ['nama_barang', 'merk', 'pn'],
                'qty_field' => 'jumlah',
                'detail_fields' => ['nama_barang', 'merk', 'pn', 'lokasi'],
            ],
            'selling_assets' => [
                'model' => asetjual::class,
                'match_fields' => ['nama_barang', 'merk', 'tipe'],
                'qty_field' => 'qty',
                'detail_fields' => ['nama_barang', 'merk', 'tipe', 'lokasi'],
            ],
        ];

        $modules = [];
        $grandTotalQty = 0;

        foreach ($tableConfigs as $moduleKey => $config) {
            $items = $config['model']::limit(self::TABLE_SCAN_LIMIT)->get();

            // Matching presisi: SEMUA kata di query harus ketemu (exact atau
            // sangat mirip) sebagai kata utuh di salah satu field - bukan
            // sekadar substring. Ini yang mencegah "mobil" nyangkut ke
            // "mobilisasi", atau "kabel utp" nyangkut ke item yang cuma "kabel".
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
                // Breakdown lengkap per varian: nama, merk, pn/sn/tipe, lokasi, qty -
                // supaya AI bisa jawab detail (bukan cuma angka) kalau ditanya lebih lanjut.
                'breakdown' => $matches->map(function ($item) use ($config, $qtyField) {
                    $detail = [];
                    foreach ($config['detail_fields'] as $field) {
                        $detail[$field] = $item->{$field} ?? null;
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
                'message' => 'Tidak ada barang yang cocok dengan kata kunci ini di modul manapun.',
            ];
        }

        return [
            'found' => true,
            'grand_total_qty' => $grandTotalQty,
            'per_modul' => $modules,
            'catatan' => 'total_qty dan grand_total_qty sudah dijumlahkan otomatis oleh sistem dari SEMUA varian yang cocok (tidak terpotong). Gunakan angka ini apa adanya, jangan hitung ulang manual.',
        ];
    }

    /**
     * Pencarian universal dengan fuzzy matching lintas semua modul.
     * Field hasil dipangkas ke yang paling esensial untuk hemat token.
     */
    private function searchEverything(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['error' => 'Kata kunci kosong'];
        }

        $results = [];

        // --- Workshop ---
        $wsItems = ws::limit(self::TABLE_SCAN_LIMIT)->get();
        $wsMatches = $this->fuzzyFilter($wsItems, $query, ['nama_barang', 'merk', 'lokasi', 'pn', 'sn']);
        if ($wsMatches->isNotEmpty()) {
            $results['workshop'] = $wsMatches->map(fn ($w) => [
                'nama_barang' => $w->nama_barang, 'merk' => $w->merk,
                'qty' => $w->qty, 'lokasi' => $w->lokasi,
            ])->values()->toArray();
        }

        // --- Project ---
        $projekItems = projek::limit(self::TABLE_SCAN_LIMIT)->get();
        $projekMatches = $this->fuzzyFilter($projekItems, $query, ['nama_barang', 'merk', 'lokasi', 'pn']);
        if ($projekMatches->isNotEmpty()) {
            $results['project'] = $projekMatches->map(fn ($p) => [
                'nama_barang' => $p->nama_barang, 'merk' => $p->merk,
                'lokasi' => $p->lokasi, 'jumlah' => $p->jumlah,
            ])->values()->toArray();
        }

        // --- Selling Assets ---
        $asetItems = asetjual::limit(self::TABLE_SCAN_LIMIT)->get();
        $asetMatches = $this->fuzzyFilter($asetItems, $query, ['nama_barang', 'merk', 'tipe', 'lokasi']);
        if ($asetMatches->isNotEmpty()) {
            $results['selling_assets'] = $asetMatches->map(fn ($a) => [
                'nama_barang' => $a->nama_barang, 'merk' => $a->merk,
                'qty' => $a->qty, 'lokasi' => $a->lokasi,
            ])->values()->toArray();
        }

        // --- DO ---
        $doItems = DoModel::limit(self::TABLE_SCAN_LIMIT)->get();
        $doMatches = $this->fuzzyFilter($doItems, $query, ['project', 'vendor', 'nomor_do']);
        if ($doMatches->isNotEmpty()) {
            $results['do'] = $doMatches->map(fn ($d) => [
                'project' => $d->project, 'vendor' => $d->vendor,
                'nomor_do' => $d->nomor_do, 'year' => $d->year,
            ])->values()->toArray();
        }

        // --- Training Certificate ---
        $certItems = TrainingCertificate::with('provider')->limit(self::TABLE_SCAN_LIMIT)->get();
        $certMatches = $this->fuzzyFilter($certItems, $query, ['title', 'holder_name']);
        if ($certMatches->isNotEmpty()) {
            $results['training_certificate'] = $certMatches->map(fn ($c) => [
                'title' => $c->title, 'holder_name' => $c->holder_name,
                'expired_date' => $c->expired_date,
            ])->values()->toArray();
        }

        // --- Training Provider ---
        $providerItems = TrainingProvider::limit(self::TABLE_SCAN_LIMIT)->get();
        $providerMatches = $this->fuzzyFilter($providerItems, $query, ['name']);
        if ($providerMatches->isNotEmpty()) {
            $results['training_provider'] = $providerMatches->map(fn ($p) => [
                'name' => $p->name,
            ])->values()->toArray();
        }

        if (empty($results)) {
            return ['found' => false, 'message' => 'Tidak ada data yang cocok dengan kata kunci ini di modul manapun.'];
        }

        return [
            'found' => true,
            'modules_matched' => array_keys($results),
            'results' => $results,
        ];
    }

    /**
     * Filter koleksi berdasarkan kemiripan string (fuzzy), toleran typo.
     * Menggunakan similar_text() untuk hitung persentase kemiripan per field,
     * ambil skor tertinggi antar field, urutkan dari yang paling mirip.
     */
    /**
     * Matching ketat berbasis KATA UTUH - dipakai khusus untuk agregasi (getItemTotals)
     * dimana satu item nyasar masuk hitungan langsung bikin total salah.
     *
     * Beda dengan fuzzyFilter() yang substring-based (longgar, cocok untuk pencarian
     * biasa yang hasilnya dicek visual oleh user), method ini mensyaratkan SEMUA kata
     * di query harus ketemu sebagai kata utuh (atau sangat mirip, toleransi typo kecil)
     * di salah satu field. Ini mencegah kasus seperti:
     * - "mobil" nyangkut ke "mobilisasi" (dulu: substring match, sekarang: kata beda)
     * - "kabel utp" nyangkut ke item yang cuma "kabel" tanpa "utp" (dulu: term dianggap
     *   substring dari value, sekarang: wajib ada kata "utp" juga)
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
                // Toleransi typo kecil per-kata, tapi threshold tinggi (85%)
                // supaya kata yang beda maknanya (mobil vs mobilisasi) tidak lolos.
                similar_text($tw, $vw, $percent);
                if ($percent >= 85) {
                    $wordFound = true;
                    break;
                }
            }
            if (!$wordFound) {
                return false; // salah satu kata di query tidak ketemu -> bukan match
            }
        }

        return true;
    }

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

                // Match langsung (substring) dapat skor tinggi
                if (str_contains($value, $term) || str_contains($term, $value)) {
                    $bestScore = max($bestScore, 90);
                    continue;
                }

                // Fuzzy per-kata: bandingkan tiap kata di value dengan term
                $words = preg_split('/\s+/', $value);
                $words[] = $value; // full string juga dibandingkan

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

    private function searchCertificates(array $args): array
    {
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

        // Fallback fuzzy kalau kosong dan ada nama yang dicari
        if ($results->isEmpty() && !empty($args['holder_name'])) {
            $all = TrainingCertificate::with('provider')->limit(self::TABLE_SCAN_LIMIT)->get();
            $results = $this->fuzzyFilter($all, $args['holder_name'], ['holder_name', 'title']);
        }

        return [
            'count' => $results->count(),
            'items' => $results->map(fn ($c) => [
                'title' => $c->title,
                'holder_name' => $c->holder_name,
                'expired_date' => $c->expired_date,
            ])->toArray(),
        ];
    }

    private function searchDo(array $args): array
    {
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

    private function getSummaryCounts(): array
    {
        return [
            'workshop_total' => ws::count(),
            'project_total' => projek::count(),
            'asset_jual_total' => asetjual::count(),
            'do_total' => DoModel::count(),
            'training_provider_total' => TrainingProvider::count(),
            'training_certificate_total' => TrainingCertificate::count(),
            'certificate_expired_total' => TrainingCertificate::whereNotNull('expired_date')
                ->where('expired_date', '<', now())->count(),
            'certificate_expiring_30_days' => TrainingCertificate::whereNotNull('expired_date')
                ->whereBetween('expired_date', [now(), now()->addDays(30)])->count(),
        ];
    }

    /**
     * Knowledge base statis untuk pertanyaan "cara/prosedur" fitur sistem.
     * Dipanggil LANGSUNG dari PHP (bukan lewat tool-calling AI), mengikuti pola
     * buildContext()/hasAny() yang dulu terbukti stabil. Ini menghilangkan risiko
     * tool_use_failed untuk pertanyaan non-data, karena tidak ada keputusan
     * "panggil fungsi mana" yang diserahkan ke model.
     *
     * PENTING: Sesuaikan/lengkapi isi $docs di bawah ini dengan detail flow
     * yang sebenarnya di sistemmu (siapa approver, tombol apa persisnya, dll).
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
                    . 'Admin: bisa kelola Workshop, Project, Selling Assets. '
                    . 'User: akses terbatas ke Workshop dan Project saja.',
            ],
            [
                'keywords' => ['tanya mtt', 'asisten ai', 'chatbot', 'ai dashboard'],
                'title' => 'Apa itu Tanya MTT',
                'content' => 'Tanya MTT adalah asisten AI di dashboard invmtt yang bisa membantu mencari data '
                    . 'inventory, status project, jumlah item, dan menjelaskan cara pakai fitur di sistem ini.',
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