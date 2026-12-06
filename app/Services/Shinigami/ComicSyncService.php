<?php

namespace App\Services\Shinigami;

use App\Exceptions\ShinigamiException;
use App\Models\Chapter;
use App\Models\Comic;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ComicSyncService
{
    public function __construct(private readonly ShinigamiClient $client) {}

    /**
     * Sinkronkan daftar update terbaru dari sumber.
     *
     * @return array{comics: int, chapters: int, pages: int}
     */
    public function syncLatest(int $pages = 2, int $perPage = 24, bool $withChapters = true): array
    {
        $stats = ['comics' => 0, 'chapters' => 0, 'pages' => 0];

        for ($page = 1; $page <= max(1, $pages); $page++) {
            $result = $this->client->mangaList([
                'type' => 'project',
                'is_update' => 'true',
                'sort' => 'latest',
                'sort_order' => 'desc',
                'page' => $page,
                'page_size' => $perPage,
            ]);

            $items = $result['data'];

            if (empty($items)) {
                break;
            }

            $stats['pages']++;

            foreach ($items as $item) {
                if (empty($item['manga_id'])) {
                    continue;
                }

                $stats['comics']++;
                $stats['chapters'] += $this->syncListItem($item, $withChapters);
            }

            if ((int) ($result['meta']['total_page'] ?? 1) <= $page) {
                break;
            }
        }

        return $stats;
    }

    /**
     * Segarkan statistik komik populer harian.
     */
    public function syncTop(int $limit = 30): int
    {
        $result = $this->client->top('daily', 1, min(max($limit, 1), 100));

        $synced = 0;

        foreach ($result['data'] as $item) {
            $id = $item['manga_id'] ?? null;

            if (! $id) {
                continue;
            }

            try {
                if (Comic::query()->whereKey($id)->exists()) {
                    $this->upsertComic($item);
                } else {
                    $this->syncComic($id);
                }

                $synced++;
            } catch (ShinigamiException) {
                continue;
            }
        }

        return $synced;
    }

    /**
     * Impor satu komik beserta seluruh daftar chapter-nya.
     */
    public function syncComic(string $mangaId, bool $withChapters = true): Comic
    {
        $detail = $this->client->mangaDetail($mangaId)['data'] ?? [];

        if (empty($detail)) {
            throw ShinigamiException::badResponse("Detail komik {$mangaId} kosong");
        }

        $comic = $this->upsertComic($detail);

        if ($withChapters) {
            $this->refreshChapters($comic);
        }

        $comic->forceFill(['synced_at' => now()])->save();

        return $comic->refresh();
    }

    /**
     * Ambil ulang seluruh daftar chapter milik komik.
     */
    public function refreshChapters(Comic $comic): int
    {
        $page = 1;
        $imported = 0;

        do {
            $result = $this->client->chapterList($comic->id, $page, 200, 'desc');
            $items = $result['data'];

            if (empty($items)) {
                break;
            }

            $imported += $this->upsertChapters($comic, $items);
            $totalPages = (int) ($result['meta']['total_page'] ?? 1);
            $page++;
        } while ($page <= $totalPages && $page <= 25);

        $this->refreshLatestChapter($comic);

        return $imported;
    }

    /**
     * Pastikan halaman gambar chapter sudah tersimpan di database.
     */
    public function ensurePages(Chapter $chapter, bool $force = false): Chapter
    {
        if (! $force && ! empty($chapter->pages)) {
            return $chapter;
        }

        $detail = $this->client->chapterDetail($chapter->id)['data'] ?? [];

        $pages = $this->buildPageUrls($detail);

        if (empty($pages)) {
            throw ShinigamiException::badResponse('Chapter tidak memiliki halaman gambar');
        }

        $chapter->forceFill([
            'number' => ! empty($detail['chapter_number']) ? (float) $detail['chapter_number'] : $chapter->number,
            'title' => $chapter->title ?: ($detail['chapter_title'] ?? null),
            'thumbnail_url' => $chapter->thumbnail_url ?: ($detail['thumbnail_image_url'] ?? null),
            'page_count' => count($pages),
            'pages' => $pages,
            'pages_fetched_at' => now(),
            'released_at' => $chapter->released_at ?: $this->parseDate($detail['release_date'] ?? null),
        ])->save();

        return $chapter->refresh();
    }

    private function syncListItem(array $item, bool $withChapters): int
    {
        $existing = Comic::find($item['manga_id']);

        $comic = $this->upsertComic($item);

        $imported = 0;

        if (! empty($item['chapters']) && is_array($item['chapters'])) {
            $imported += $this->upsertChapters($comic, $item['chapters']);
        }

        if ($withChapters && ($existing === null || empty($item['chapters']))) {
            $imported += $this->refreshChapters($comic);
        }

        return $imported;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function upsertComic(array $payload): Comic
    {
        $id = $payload['manga_id'] ?? $payload['id'] ?? null;

        if (! $id) {
            throw ShinigamiException::badResponse('Data komik tidak memiliki ID');
        }

        $existing = Comic::find($id);
        $taxonomy = isset($payload['taxonomy']) && is_array($payload['taxonomy']) ? $payload['taxonomy'] : null;

        $title = trim((string) ($payload['title'] ?? $existing?->title ?? 'Tanpa judul'));

        $values = [
            'slug' => $existing?->slug ?: $this->uniqueSlug($title, $id),
            'title' => $title !== '' ? $title : 'Tanpa judul',
            'alternative_title' => $this->pick($payload, 'alternative_title', $existing?->alternative_title),
            'description' => $this->pick($payload, 'description', $existing?->description),
            'cover_url' => $this->pickUrl($payload, 'cover_image_url', $existing?->cover_url),
            'cover_portrait_url' => $this->pickUrl($payload, 'cover_portrait_url', $existing?->cover_portrait_url),
            'country_id' => $this->pick($payload, 'country_id', $existing?->country_id),
            'status' => ! empty($payload['status']) ? (int) $payload['status'] : ($existing?->status ?? 1),
            'release_year' => ! empty($payload['release_year']) ? (int) $payload['release_year'] : $existing?->release_year,
            'rating' => isset($payload['user_rate']) ? round((float) $payload['user_rate'], 2) : ($existing?->rating ?? 0),
            'views' => isset($payload['view_count']) ? (int) $payload['view_count'] : ($existing?->views ?? 0),
            'bookmark_count' => isset($payload['bookmark_count']) ? (int) $payload['bookmark_count'] : ($existing?->bookmark_count ?? 0),
            'rank' => isset($payload['rank']) ? (int) $payload['rank'] : $existing?->rank,
            'source' => 'shinigami',
            'synced_at' => now(),
        ];

        if (array_key_exists('latest_chapter_number', $payload) && $payload['latest_chapter_number'] !== null) {
            $values['latest_chapter_number'] = (float) $payload['latest_chapter_number'];
        }

        $latestAt = $payload['latest_chapter_time'] ?? $payload['latest_chapter_at'] ?? null;

        if ($latestAt) {
            $values['latest_chapter_at'] = $this->parseDate($latestAt);
        } elseif (! $existing) {
            $values['latest_chapter_at'] = null;
        }

        $format = $taxonomy ? data_get($taxonomy, 'Format.0.slug') : null;

        $values['format'] = $format
            ?: $existing?->format
            ?: $this->inferFormat($values['country_id']);

        if ($taxonomy !== null) {
            $values['genres'] = $this->taxonomyNames($taxonomy, 'Genre');
            $values['genre_slugs'] = $this->taxonomySlugs($taxonomy, 'Genre');
            $values['authors'] = $this->taxonomyNames($taxonomy, 'Author');
            $values['artists'] = $this->taxonomyNames($taxonomy, 'Artist');
        }

        return Comic::updateOrCreate(['id' => $id], $values);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function upsertChapters(Comic $comic, array $items): int
    {
        $now = now();
        $rows = [];

        foreach ($items as $item) {
            $chapterId = $item['chapter_id'] ?? null;

            if (! $chapterId || ! isset($item['chapter_number'])) {
                continue;
            }

            $rows[$chapterId] = [
                'id' => $chapterId,
                'comic_id' => $comic->id,
                'number' => (float) $item['chapter_number'],
                'title' => ! empty($item['chapter_title']) ? (string) $item['chapter_title'] : null,
                'thumbnail_url' => ! empty($item['thumbnail_image_url']) ? (string) $item['thumbnail_image_url'] : null,
                'view_count' => (int) ($item['view_count'] ?? 0),
                'released_at' => $this->parseDate($item['release_date'] ?? $item['created_at'] ?? null) ?? $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (empty($rows)) {
            return 0;
        }

        foreach (array_chunk(array_values($rows), 50) as $chunk) {
            DB::table('chapters')->upsert(
                $chunk,
                ['id'],
                ['number', 'title', 'thumbnail_url', 'view_count', 'released_at', 'updated_at'],
            );
        }

        $this->refreshLatestChapter($comic);

        return count($rows);
    }

    private function refreshLatestChapter(Comic $comic): void
    {
        $latest = $comic->chapters()->orderByDesc('number')->first();

        $comic->forceFill([
            'latest_chapter_number' => $latest?->number,
            'latest_chapter_at' => $latest?->released_at ?? $comic->latest_chapter_at,
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return array<int, string>
     */
    private function buildPageUrls(array $detail): array
    {
        $base = rtrim((string) ($detail['base_url'] ?? ''), '/');

        if ($base === '') {
            $base = 'https://assets.shngm.id';
        }

        $path = trim((string) data_get($detail, 'chapter.path', ''), '/');
        $names = data_get($detail, 'chapter.data', []);

        if (! is_array($names)) {
            return [];
        }

        $pages = [];

        foreach ($names as $name) {
            if (is_array($name)) {
                $name = $name['path'] ?? $name['name'] ?? null;
            }

            if (! is_string($name) || $name === '') {
                continue;
            }

            if (str_starts_with($name, 'http://') || str_starts_with($name, 'https://')) {
                $pages[] = $name;

                continue;
            }

            $pages[] = $base.'/'.($path !== '' ? $path.'/' : '').ltrim($name, '/');
        }

        return array_values(array_unique($pages));
    }

    private function uniqueSlug(string $title, string $id): string
    {
        $base = Str::slug(Str::limit($title, 80, ''));
        $base = $base !== '' ? $base : 'komik';

        $slug = $base;
        $suffix = substr($id, 0, 6);

        if (Comic::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
        }

        while (Comic::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}-".Str::lower(Str::random(4));
        }

        return $slug;
    }

    private function inferFormat(?string $countryId): string
    {
        return match ($countryId) {
            'KR' => 'manhwa',
            'CN', 'TW' => 'manhua',
            'JP' => 'manga',
            default => 'manhwa',
        };
    }

    /**
     * @param  array<string, mixed>  $taxonomy
     * @return array<int, string>
     */
    private function taxonomyNames(array $taxonomy, string $key): array
    {
        return collect(Arr::get($taxonomy, $key, []))
            ->pluck('name')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $taxonomy
     * @return array<int, string>
     */
    private function taxonomySlugs(array $taxonomy, string $key): array
    {
        return collect(Arr::get($taxonomy, $key, []))
            ->pluck('slug')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function pick(array $payload, string $key, mixed $fallback = null): mixed
    {
        $value = $payload[$key] ?? null;

        return $value !== null && $value !== '' ? $value : $fallback;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function pickUrl(array $payload, string $key, ?string $fallback): ?string
    {
        $value = $payload[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : $fallback;
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }

        try {
            return CarbonImmutable::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
