<?php

namespace App\Services\Sources;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class KomikuScraper
{
    private const BASE_URL = 'https://komiku.org';

    /**
     * Ambil detail komik dan seluruh daftar chapter dari halaman Komiku.
     *
     * @return array<string, mixed>
     */
    public function fetch(string $slugOrUrl): array
    {
        $url = str_starts_with($slugOrUrl, 'http')
            ? $slugOrUrl
            : self::BASE_URL.'/manga/'.trim($slugOrUrl, '/').'/';

        $html = $this->get($url);
        $crawler = new Crawler($html, $url);

        if ($crawler->filter('h1')->count() === 0) {
            throw new RuntimeException("Halaman komik tidak dikenali: {$url}");
        }

        $title = $this->text($crawler, 'h1 [itemprop="name"]')
            ?: trim(preg_replace('/^Komik\s+/i', '', $this->text($crawler, 'h1')));

        if ($title === '') {
            throw new RuntimeException("Judul komik tidak ditemukan: {$url}");
        }

        $info = $this->infoTable($crawler);

        $genres = [];
        $genreSlugs = [];

        $crawler->filter('table.inftable a[href*="/genre/"]')->each(function (Crawler $node) use (&$genres, &$genreSlugs): void {
            $name = trim($node->text());

            if ($name === '') {
                return;
            }

            $genres[] = $name;
            $href = (string) $node->attr('href');
            $genreSlugs[] = trim(basename(rtrim($href, '/')), '/');
        });

        if ($genres === [] && isset($info['Genre'])) {
            foreach (preg_split('/\s{2,}/', $info['Genre']) ?: [] as $name) {
                $genres[] = $name;
            }
        }

        $description = $this->text($crawler, '[itemprop="description"]')
            ?: $this->text($crawler, '#Sinopsis .desc')
            ?: $this->text($crawler, '#Sinopsis');

        $cover = '';

        if ($crawler->filter('#Informasi .ims img')->count() > 0) {
            $cover = (string) $crawler->filter('#Informasi .ims img')->first()->attr('src');
        }

        $chapters = [];

        $crawler->filter('#Daftar_Chapter a[href]')->each(function (Crawler $node) use (&$chapters, $url): void {
            $href = $this->absolute((string) $node->attr('href'), $url);
            $label = trim($node->text());
            $number = $this->chapterNumber($label, $href);

            if ($number === null) {
                return;
            }

            $chapters[$number] = [
                'number' => $number,
                'title' => $label !== '' ? $label : 'Chapter '.$number,
                'source_url' => $href,
                'released_at' => null,
                'view_count' => 0,
            ];
        });

        // Tanggal rilis ada di kolom kedua tabel daftar chapter.
        $dates = [];
        $crawler->filter('#Daftar_Chapter tr')->each(function (Crawler $row) use (&$dates): void {
            if ($row->filter('a[href]')->count() === 0) {
                return;
            }

            $href = $this->absolute((string) $row->filter('a[href]')->first()->attr('href'), self::BASE_URL);
            $text = trim($row->text());

            if (preg_match('#(\d{1,2})/(\d{1,2})/(\d{4})#', $text, $match)) {
                $dates[$href] = CarbonImmutable::createFromFormat('!d/m/Y', "{$match[1]}/{$match[2]}/{$match[3]}") ?: null;
            }
        });

        foreach ($chapters as $number => $chapter) {
            if (isset($dates[$chapter['source_url']])) {
                $chapters[$number]['released_at'] = $dates[$chapter['source_url']];
            }
        }

        ksort($chapters);

        return [
            'source' => 'komiku',
            'slug' => basename(rtrim(parse_url($url, PHP_URL_PATH) ?: '', '/')),
            'source_url' => $url,
            'title' => $title,
            'alternative_title' => $info['Judul Alternatif'] ?? null,
            'description' => $description !== '' ? $description : null,
            'cover_url' => $cover !== '' ? $cover : null,
            'format' => $this->format($info['Tipe'] ?? null),
            'status' => $this->status($info['Status'] ?? null),
            'release_year' => isset($info['Tahun']) && is_numeric($info['Tahun']) ? (int) $info['Tahun'] : null,
            'rating' => 0,
            'views' => 0,
            'authors' => $this->people($info['Author'] ?? $info['Pengarang'] ?? null),
            'artists' => $this->people($info['Artist'] ?? $info['Artis'] ?? null),
            'genres' => array_values(array_unique($genres)),
            'genre_slugs' => array_values(array_unique($genreSlugs)),
            'chapters' => array_values($chapters),
        ];
    }

    /**
     * Ambil URL gambar dari halaman baca Komiku.
     *
     * @return array<int, string>
     */
    public function chapterPages(string $url): array
    {
        $html = $this->get($url);
        $crawler = new Crawler($html, $url);

        $pages = [];

        $crawler->filter('#Baca_Komik img')->each(function (Crawler $node) use (&$pages, $url): void {
            $src = (string) ($node->attr('src') ?: $node->attr('data-src'));

            if ($src === '' || ! str_contains($src, '/upload')) {
                return;
            }

            $pages[] = $this->absolute($src, $url);
        });

        return array_values(array_unique($pages));
    }

    private function get(string $url): string
    {
        $response = Http::withHeaders([
            'User-Agent' => (string) config('services.shinigami.user_agent', 'ManhwaDex/1.0'),
            'Accept' => 'text/html,application/xhtml+xml',
            'Referer' => self::BASE_URL.'/',
        ])->timeout(40)->retry(2, 400)->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Gagal mengambil {$url} (HTTP {$response->status()})");
        }

        return $response->body();
    }

    /**
     * @return array<string, string>
     */
    private function infoTable(Crawler $crawler): array
    {
        $info = [];

        $crawler->filter('table.inftable tr')->each(function (Crawler $row) use (&$info): void {
            $text = trim(preg_replace('/\s+/', ' ', $row->text()));

            if (! str_contains($text, ':')) {
                return;
            }

            [$key, $value] = explode(':', $text, 2);
            $info[trim($key)] = trim($value);
        });

        return $info;
    }

    private function text(Crawler $crawler, string $selector): string
    {
        if ($crawler->filter($selector)->count() === 0) {
            return '';
        }

        return trim(preg_replace('/\s+/', ' ', $crawler->filter($selector)->first()->text()) ?? '');
    }

    private function chapterNumber(string $label, string $url): ?float
    {
        if (preg_match('/chapter[\s\-_]*([0-9]+(?:[.,\-][0-9]+)?)/i', $label, $match)) {
            return (float) str_replace([',', '-'], ['.', '.'], $match[1]);
        }

        if (preg_match('/chapter[-\s]*([0-9]+(?:[.\-][0-9]+)?)/i', $url, $match)) {
            return (float) str_replace('-', '.', $match[1]);
        }

        return null;
    }

    private function absolute(string $href, string $base): string
    {
        $href = trim($href);

        if ($href === '') {
            return $base;
        }

        if (str_starts_with($href, '//')) {
            return 'https:'.$href;
        }

        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        $origin = (parse_url($base, PHP_URL_SCHEME) ?: 'https').'://'.(parse_url($base, PHP_URL_HOST) ?: 'komiku.org');

        return $origin.'/'.ltrim($href, '/');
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
