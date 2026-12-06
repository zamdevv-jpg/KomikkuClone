<?php

namespace App\Services\Sources;

use App\Models\Comic;
use App\Support\TitleKey;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class SourceSyncService
{
    public function __construct(
        private readonly KomikuScraper $komiku,
        private readonly IkiruScraper $ikiru,
    ) {}

    /**
     * Impor satu judul dari sumber tertentu dan simpan ke katalog.
     *
     * @return array{status: string, comic: Comic, chapters: int}
     */
    public function import(string $source, string $slug, bool $withChapters = true): array
    {
        $payload = $this->fetch($source, $slug);

        return $this->store($payload, $withChapters);
    }

    /**
     * @return array<string, mixed>
     */
    public function fetch(string $source, string $slug): array
    {
        return match ($source) {
            'komiku' => $this->komiku->fetch($slug),
            'ikiru' => $this->ikiru->fetch($slug),
            default => throw new RuntimeException("Sumber komik tidak dikenal: {$source}"),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{status: string, comic: Comic, chapters: int}
     */
    public function store(array $payload, bool $withChapters = true): array
    {
        $title = trim((string) ($payload['title'] ?? ''));

        if ($title === '') {
            throw new RuntimeException('Judul komik kosong.');
        }

        $titleKey = TitleKey::make($title);
        $alternativeKey = TitleKey::make($payload['alternative_title'] ?? null);

        $existing = Comic::query()
            ->where('source_url', $payload['source_url'])
            ->first();

        if (! $existing && $titleKey !== '') {
            $existing = Comic::query()->where('title_key', $titleKey)->first();
        }

        if (! $existing && $alternativeKey !== '') {
            $existing = Comic::query()->where('title_key', $alternativeKey)->first();
        }

        if ($existing) {
            // Judul yang sama dari sumber lain tidak diimpor ulang agar
            // katalog tidak menampilkan komik ganda.
            if ($existing->source !== $payload['source'] || $existing->source_url !== $payload['source_url']) {
                return ['status' => 'duplicate', 'comic' => $existing, 'chapters' => 0];
            }

            $existing->fill($this->comicValues($payload, $existing));
            $existing->save();

            $count = $withChapters ? $this->syncChapters($existing, (array) $payload['chapters']) : 0;
            $this->refreshLatestChapter($existing);

            return ['status' => 'updated', 'comic' => $existing->refresh(), 'chapters' => $count];
        }

        $id = (string) Uuid::uuid5(Uuid::NAMESPACE_URL, (string) $payload['source_url']);

        $comic = Comic::query()->create([
            'id' => $id,
            'slug' => $this->uniqueSlug($title, $id),
            ...$this->comicValues($payload),
        ]);

        $count = $withChapters ? $this->syncChapters($comic, (array) $payload['chapters']) : 0;
        $this->refreshLatestChapter($comic);

        return ['status' => 'imported', 'comic' => $comic->refresh(), 'chapters' => $count];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function comicValues(array $payload, ?Comic $existing = null): array
    {
        return [
            'title' => trim((string) $payload['title']),
            'title_key' => TitleKey::make($payload['title']),
            'alternative_title' => $payload['alternative_title'] ?? $existing?->alternative_title,
            'description' => $payload['description'] ?? $existing?->description,
            'cover_url' => $payload['cover_url'] ?? $existing?->cover_url,
            'cover_portrait_url' => $payload['cover_url'] ?? $existing?->cover_portrait_url,
            'country_id' => $this->country($payload['format'] ?? null) ?? $existing?->country_id,
            'format' => $payload['format'] ?? $existing?->format,
            'status' => (int) ($payload['status'] ?? $existing?->status ?? 1),
            'release_year' => $payload['release_year'] ?? $existing?->release_year,
            'genres' => $payload['genres'] ?? $existing?->genres,
            'genre_slugs' => $payload['genre_slugs'] ?? $existing?->genre_slugs,
            'authors' => $payload['authors'] ?? $existing?->authors,
            'artists' => $payload['artists'] ?? $existing?->artists,
            'rating' => (float) ($payload['rating'] ?? $existing?->rating ?? 0),
            'views' => (int) ($payload['views'] ?? $existing?->views ?? 0),
            'source' => (string) $payload['source'],
            'source_url' => (string) $payload['source_url'],
            'synced_at' => now(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $chapters
     */
    private function syncChapters(Comic $comic, array $chapters): int
    {
        if ($chapters === []) {
            return 0;
        }

        $now = now();
        $rows = [];

        foreach ($chapters as $chapter) {
            $number = round((float) ($chapter['number'] ?? 0), 2);
            $id = (string) Uuid::uuid5(Uuid::NAMESPACE_URL, "chapter|{$comic->source}|{$comic->id}|{$number}");

            $rows[$id] = [
                'id' => $id,
                'comic_id' => $comic->id,
                'source' => $comic->source,
                'source_url' => $chapter['source_url'] ?? null,
                'number' => $number,
                'title' => $chapter['title'] ?? 'Chapter '.$number,
                'view_count' => (int) ($chapter['view_count'] ?? 0),
                'page_count' => 0,
                'released_at' => $chapter['released_at'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk(array_values($rows), 100) as $chunk) {
            DB::table('chapters')->upsert(
                $chunk,
                ['id'],
                ['source', 'source_url', 'number', 'title', 'view_count', 'released_at', 'updated_at'],
            );
        }

        return count($rows);
    }

    private function refreshLatestChapter(Comic $comic): void
    {
        $latest = $comic->chapters()->orderByDesc('number')->first();
        $latestAt = $comic->chapters()->whereNotNull('released_at')->max('released_at');

        $comic->forceFill([
            'latest_chapter_number' => $latest?->number,
            'latest_chapter_at' => $latestAt
                ? ($latestAt instanceof CarbonInterface ? $latestAt : Carbon::parse($latestAt))
                : $latest?->created_at,
            'synced_at' => now(),
        ])->save();
    }

    private function uniqueSlug(string $title, string $id): string
    {
        $base = Str::slug($title) ?: 'komik';
        $slug = $base;
        $suffix = substr($id, 0, 6);

        while (Comic::query()->where('slug', $slug)->whereKeyNot($id)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix = substr(hash('sha1', $slug.microtime()), 0, 6);
        }

        return $slug;
    }

    private function country(?string $format): ?string
    {
        return match ($format) {
            'manga' => 'JP',
            'manhwa' => 'KR',
            'manhua' => 'CN',
            default => null,
        };
    }
}
