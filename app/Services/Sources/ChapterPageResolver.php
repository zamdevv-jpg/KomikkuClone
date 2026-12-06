<?php

namespace App\Services\Sources;

use App\Models\Chapter;
use App\Services\Shinigami\ComicSyncService;
use RuntimeException;

class ChapterPageResolver
{
    public function __construct(
        private readonly ComicSyncService $shinigami,
        private readonly KomikuScraper $komiku,
        private readonly IkiruScraper $ikiru,
    ) {}

    public function ensure(Chapter $chapter, bool $force = false): Chapter
    {
        if (! $force && ! empty($chapter->pages)) {
            return $chapter;
        }

        if (($chapter->source ?: 'shinigami') === 'shinigami') {
            return $this->shinigami->ensurePages($chapter, $force);
        }

        if (! $chapter->source_url) {
            throw new RuntimeException('Chapter tidak memiliki URL sumber.');
        }

        $pages = match ($chapter->source) {
            'komiku' => $this->komiku->chapterPages($chapter->source_url),
            'ikiru' => $this->ikiru->chapterPages($chapter->source_url),
            default => throw new RuntimeException("Sumber chapter tidak dikenal: {$chapter->source}"),
        };

        if ($pages === []) {
            throw new RuntimeException('Chapter tidak memiliki halaman gambar.');
        }

        $chapter->forceFill([
            'page_count' => count($pages),
            'pages' => $pages,
            'pages_fetched_at' => now(),
        ])->save();

        return $chapter->refresh();
    }
}
