<?php

namespace App\Services\Sources;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IkiruScraper
{
    private const BASE_URL = 'https://ikiru.my';

    /**
     * Ambil detail komik dari data Inertia pada halaman Ikiru.
     *
     * @return array<string, mixed>
     */
    public function fetch(string $slugOrUrl): array
    {
        $url = str_starts_with($slugOrUrl, 'http')
            ? $slugOrUrl
            : self::BASE_URL.'/manga/'.trim($slugOrUrl, '/');

        $props = $this->pageProps($url);
        $manga = $props['manga'] ?? null;

        if (! is_array($manga) || empty($manga['title'])) {
            throw new RuntimeException("Detail komik Ikiru tidak ditemukan: {$url}");
        }

        $slug = (string) ($manga['slug'] ?? basename(parse_url($url, PHP_URL_PATH) ?: ''));

        $genres = [];
        $genreSlugs = [];

        foreach ((array) ($manga['genres'] ?? []) as $genre) {
            if (! is_array($genre) || empty($genre['name'])) {
                continue;
            }

            $genres[] = (string) $genre['name'];
            $genreSlugs[] = (string) ($genre['slug'] ?? '');
        }

        $chapters = [];

        foreach ((array) ($manga['chapters'] ?? []) as $chapter) {
            $number = $chapter['chapter_number'] ?? null;

            if ($number === null || ! is_numeric($number)) {
                continue;
            }

            $number = (float) $number;
            $chapterUrl = self::BASE_URL.'/manga/'.$slug.'/chapter/'.$this->number($number);

            $chapters[$number] = [
                'number' => $number,
                'title' => trim((string) ($chapter['title'] ?? '')) ?: 'Chapter '.$this->number($number),
                'source_url' => $chapterUrl,
                'released_at' => $this->date($chapter['updated_at'] ?? $chapter['created_at'] ?? null),
                'view_count' => (int) ($chapter['views_count'] ?? 0),
            ];
        }

        ksort($chapters);

        return [
            'source' => 'ikiru',
            'slug' => $slug,
            'source_url' => $url,
            'title' => trim((string) $manga['title']),
            'alternative_title' => null,
            'description' => $this->clean((string) ($manga['synopsis'] ?? '')),
            'cover_url' => $manga['poster'] ?? null,
            'format' => $this->format($manga['type'] ?? null),
            'status' => $this->status($manga['status'] ?? null),
            'release_year' => ! empty($manga['release_year']) ? (int) $manga['release_year'] : null,
            'rating' => is_numeric($manga['rating'] ?? null) ? round((float) $manga['rating'], 2) : 0,
            'views' => (int) ($manga['views_count'] ?? 0),
            'authors' => $this->people($manga['author'] ?? null),
            'artists' => $this->people($manga['artist'] ?? null),
            'genres' => array_values(array_unique($genres)),
            'genre_slugs' => array_values(array_unique(array_filter($genreSlugs))),
            'chapters' => array_values($chapters),
        ];
    }

    /**
     * Ambil URL gambar dari halaman baca Ikiru.
     *
     * @return array<int, string>
     */
    public function chapterPages(string $url): array
    {
        $props = $this->pageProps($url);
        $images = $props['chapter']['images'] ?? null;

        if (! is_array($images)) {
            return [];
        }

        usort($images, fn (array $a, array $b) => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));

        $pages = [];

        foreach ($images as $image) {
            $path = trim((string) ($image['image_path'] ?? ''));

            if ($path !== '') {
                $pages[] = $path;
            }
        }

        return array_values(array_unique($pages));
    }

    /**
     * @return array<string, mixed>
     */
    private function pageProps(string $url): array
    {
        $response = Http::withHeaders([
            'User-Agent' => (string) config('services.shinigami.user_agent', 'ManhwaDex/1.0'),
            'Accept' => 'text/html,application/xhtml+xml',
        ])->timeout(40)->retry(2, 400)->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Gagal mengambil {$url} (HTTP {$response->status()})");
        }

        $html = $response->body();

        if (! preg_match('/data-page="([^"]+)"/s', $html, $match)) {
            throw new RuntimeException("Data halaman Ikiru tidak ditemukan: {$url}");
        }

        $json = json_decode(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);

        if (! is_array($json)) {
            throw new RuntimeException("Data halaman Ikiru tidak valid: {$url}");
        }

        return is_array($json['props'] ?? null) ? $json['props'] : [];
    }

    private function clean(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? '');
    }

    private function date(?string $value): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function number(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }

    private function format(?string $type): string
    {
        return match (mb_strtolower(trim((string) $type))) {
            'manga' => 'manga',
            'manhwa' => 'manhwa',
            'manhua' => 'manhua',
            default => 'manga',
        };
    }

    private function status(?string $status): int
    {
        return match (mb_strtolower(trim((string) $status))) {
            'end', 'ended', 'tamat', 'completed', 'complete' => 2,
            'hiatus' => 3,
            default => 1,
        };
    }

    /**
     * @return array<int, string>
     */
    private function people(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '-') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[,;]/', $value))));
    }
}
