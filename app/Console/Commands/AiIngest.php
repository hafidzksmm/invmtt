<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AiDocument;
use App\Models\ws;
use App\Models\projek;
use App\Models\asetjual;
use App\Models\DoModel;
use App\Models\TrainingProvider;
use App\Models\TrainingCertificate;
use Illuminate\Support\Str;

class AiIngest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ai:ingest {--limit=1000 : Max rows per table to ingest}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingest selected DB tables into ai_documents for AI knowledge base.';

    public function handle()
    {
        $limit = (int) $this->option('limit');

        $mappings = [
            'workshop' => ['model' => ws::class, 'fields' => ['nama_barang','merk','pn','sn','deskripsi','lokasi'], 'access' => 'all'],
            'project' => ['model' => projek::class, 'fields' => ['nama_barang','merk','pn','jenis','tipe','ukuran','lokasi'], 'access' => 'all'],
            'selling_assets' => ['model' => asetjual::class, 'fields' => ['nama_barang','merk','tipe','jenis','pn','sn','deskripsi','lokasi'], 'access' => 'admin'],
            'do' => ['model' => DoModel::class, 'fields' => ['nomor_do','project','vendor','year'], 'access' => 'admin'],
            'training_provider' => ['model' => TrainingProvider::class, 'fields' => ['name'], 'access' => 'all'],
            'training_certificate' => ['model' => TrainingCertificate::class, 'fields' => ['title','holder_name','note'], 'access' => 'all'],
        ];

        foreach ($mappings as $table => $cfg) {
            $this->info("Ingesting {$table}...");
            $items = $cfg['model']::limit($limit)->get();
            foreach ($items as $item) {
                $sourceId = $item->id ?? null;
                if (!$sourceId) {
                    continue;
                }

                $title = $item->nama_barang ?? $item->title ?? $item->name ?? $item->nomor_do ?? '';

                $parts = [];
                foreach ($cfg['fields'] as $f) {
                    $v = $item->{$f} ?? null;
                    if ($v !== null && $v !== '') {
                        $parts[] = (string) $v;
                    }
                }

                $content = Str::limit(implode(' | ', $parts), 5500);

                AiDocument::updateOrCreate(
                    ['source_table' => $table, 'source_id' => $sourceId],
                    ['title' => $title, 'content' => $content, 'access' => $cfg['access']]
                );
            }
        }

        $this->info('AI ingest completed.');
        return 0;
    }
}
