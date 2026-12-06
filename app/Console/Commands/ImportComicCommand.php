<?php

namespace App\Console\Commands;

use App\Exceptions\ShinigamiException;
use App\Services\Shinigami\ComicSyncService;
use Illuminate\Console\Command;

class ImportComicCommand extends Command
{
    protected $signature = 'comics:import
        {manga : ID manga dari sumber (UUID)}
        {--no-chapters : Jangan ambil daftar chapter}';

    protected $description = 'Impor satu komik beserta chapter-nya dari sumber';

    public function handle(ComicSyncService $sync): int
    {
        $this->components->info('Mengimpor komik...');

        try {
            $comic = $sync->syncComic($this->argument('manga'), ! $this->option('no-chapters'));
        } catch (ShinigamiException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->twoColumnDetail('Judul', $comic->title);
        $this->components->twoColumnDetail('Slug', $comic->slug);
        $this->components->twoColumnDetail('Chapter', (string) $comic->chapters()->count());
        $this->components->twoColumnDetail('Lokasi', route('comics.show', $comic));

        return self::SUCCESS;
    }
}
