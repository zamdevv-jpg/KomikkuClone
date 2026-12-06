<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Comic;
use App\Support\GenreCatalog;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $hero = Comic::query()
            ->with('latestChapter')
            ->whereNotNull('cover_url')
            ->orderByDesc('rating')
            ->orderByDesc('views')
            ->first()
            ?? Comic::query()->with('latestChapter')->first();

        $updates = Comic::query()
            ->with('latestChapter')
            ->whereNotNull('latest_chapter_at')
            ->orderByDesc('latest_chapter_at')
            ->limit(18)
            ->get();

        $trending = Comic::query()
            ->with('latestChapter')
            ->orderByDesc('views')
            ->limit(10)
            ->get();

        $popular = Comic::query()
            ->with('latestChapter')
            ->orderByRaw('(views * 0.7) + (COALESCE(rating, 0) * 1000) desc')
            ->limit(10)
            ->get();

        $recommended = collect(array_keys(config('komik.formats')))
            ->mapWithKeys(fn (string $format) => [
                $format => Comic::query()
                    ->with('latestChapter')
                    ->where('format', $format)
                    ->orderByDesc('rating')
                    ->orderByDesc('views')
                    ->limit(8)
                    ->get(),
            ])
            ->filter(fn (Collection $comics) => $comics->isNotEmpty());

        $genres = collect(GenreCatalog::options())->take(12)->values()->all();

        $totalComics = Comic::query()->count();
        $totalChapters = Chapter::query()->count();

        return view('home', compact(
            'hero',
            'updates',
            'trending',
            'popular',
            'recommended',
            'genres',
            'totalComics',
            'totalChapters',
        ));
    }
}
