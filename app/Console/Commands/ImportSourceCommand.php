<?php

namespace App\Console\Commands;

use App\Services\Sources\SourceSyncService;
use Illuminate\Console\Command;
use Throwable;

class ImportSourceCommand extends Command
{
    protected $signature = 'comics:import-source
        {source : Sumber komik (komiku atau ikiru)}
        {--slug=* : Slug halaman detail yang ingin diimpor}
        {--limit=0 : Batasi jumlah judul (0 = semua slug kurasi)}
        {--no-chapters : Lewati daftar chapter}';

    protected $description = 'Impor komik dari Komiku atau Ikiru dengan deteksi judul duplikat';

    public function handle(SourceSyncService $sync): int
    {
        $source = mb_strtolower((string) $this->argument('source'));
        $config = config("komik.sources.{$source}");

        if (! is_array($config) || ! in_array($source, ['komiku', 'ikiru'], true)) {
            $this->components->error("Sumber tidak dikenal: {$source}. Gunakan komiku atau ikiru.");

            return self::FAILURE;
        }

        $slugs = (array) $this->option('slug');

        if ($slugs === []) {
            $slugs = (array) ($config['slugs'] ?? []);
        }

        $limit = (int) $this->option('limit');

        if ($limit > 0) {
            $slugs = array_slice($slugs, 0, $limit);
        }

        $withChapters = ! $this->option('no-chapters');
        $stats = ['imported' => 0, 'updated' => 0, 'duplicate' => 0, 'failed' => 0];
        $chapters = 0;

        foreach ($slugs as $slug) {
            try {
                $result = $sync->import($source, (string) $slug, $withChapters);
                $stats[$result['status']] = ($stats[$result['status']] ?? 0) + 1;
                $chapters += $result['chapters'];

                $status = match ($result['status']) {
                    'imported' => 'BARU',
                    'updated' => 'DIPERBARUI',
                    default => 'DUPLIKAT',
                };

                $this->components->twoColumnDetail(
                    $result['comic']->title,
                    "{$status} · {$result['comic']->source_label} · {$result['comic']->chapters()->count()} chapter",
                );
            } catch (Throwable $exception) {
                $stats['failed']++;
                $this->components->error("{$slug}: {$exception->getMessage()}");
            }
        }

        $this->newLine();
        $this->components->twoColumnDetail('Sumber', $config['name']);
        $this->components->twoColumnDetail('Komik baru', (string) $stats['imported']);
        $this->components->twoColumnDetail('Diperbarui', (string) $stats['updated']);
        $this->components->twoColumnDetail('Duplikat dilewati', (string) $stats['duplicate']);
        $this->components->twoColumnDetail('Chapter diproses', (string) $chapters);
        $this->components->twoColumnDetail('Gagal', (string) $stats['failed']);

        return $stats['failed'] > 0 && $stats['imported'] === 0 ? self::FAILURE : self::SUCCESS;
    }
}
