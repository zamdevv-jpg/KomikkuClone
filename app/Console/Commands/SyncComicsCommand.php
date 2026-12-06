<?php

namespace App\Console\Commands;

use App\Exceptions\ShinigamiException;
use App\Services\Shinigami\ComicSyncService;
use Illuminate\Console\Command;

class SyncComicsCommand extends Command
{
    protected $signature = 'comics:sync
        {--pages=2 : Jumlah halaman daftar update yang diambil}
        {--per-page=24 : Jumlah komik per halaman}
        {--top=30 : Jumlah komik populer yang disegarkan}
        {--no-chapters : Lewati pengambilan daftar chapter}';

    protected $description = 'Sinkronkan komik dan chapter terbaru dari sumber Shinigami Scans';

    public function handle(ComicSyncService $sync): int
    {
        $withChapters = ! $this->option('no-chapters');

        $this->components->info('Mengambil daftar update terbaru...');

        try {
            $latest = $sync->syncLatest(
                (int) $this->option('pages'),
                (int) $this->option('per-page'),
                $withChapters,
            );
        } catch (ShinigamiException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->twoColumnDetail('Daftar halaman', (string) $latest['pages']);
        $this->components->twoColumnDetail('Komik diproses', (string) $latest['comics']);
        $this->components->twoColumnDetail('Chapter disimpan', (string) $latest['chapters']);

        $top = (int) $this->option('top');

        if ($top > 0) {
            $this->components->info('Menyegarkan statistik komik populer...');
            $synced = $sync->syncTop($top);
            $this->components->twoColumnDetail('Komik populer', (string) $synced);
        }

        $this->newLine();
        $this->components->info('Sinkronisasi selesai.');

        return self::SUCCESS;
    }
}
