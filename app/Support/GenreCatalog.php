<?php

namespace App\Support;

use App\Models\Comic;
use App\Services\Shinigami\ShinigamiClient;
use Illuminate\Support\Facades\Cache;

class GenreCatalog
{
    /**
     * Genre options for filters and navigation.
     *
     * @return array<int, array{name: string, slug: string}>
     */
    public static function options(): array
    {
        $genres = Cache::remember('shinigami.genres', now()->addDay(), function () {
            try {
                return collect(app(ShinigamiClient::class)->genres()['data'])
                    ->map(fn (array $genre) => [
                        'name' => (string) $genre['name'],
                        'slug' => (string) $genre['slug'],
                    ])
                    ->values()
                    ->all();
            } catch (\Throwable) {
                return [];
            }
        });

        if (! empty($genres)) {
            return $genres;
        }

        return Comic::query()
            ->whereNotNull('genres')
            ->get(['genres', 'genre_slugs'])
            ->flatMap(function (Comic $comic) {
                $names = (array) $comic->genres;
                $slugs = (array) $comic->genre_slugs;

                return collect($slugs)->map(fn ($slug, $index) => [
                    'name' => $names[$index] ?? ucfirst((string) $slug),
                    'slug' => (string) $slug,
                ]);
            })
            ->unique('slug')
            ->sortBy('name')
            ->values()
            ->all();
    }
}
