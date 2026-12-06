<?php

namespace App\Http\Controllers;

use App\Models\Comic;
use App\Models\ReadingProgress;
use App\Support\GenreCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComicController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));
        $format = (string) $request->query('format', '');
        $genre = (string) $request->query('genre', '');
        $status = (int) $request->query('status', 0);
        $sort = (string) $request->query('sort', 'latest');

        $format = array_key_exists($format, config('komik.formats')) ? $format : '';
        $sort = array_key_exists($sort, config('komik.sorts')) ? $sort : 'latest';

        $comics = $this->applySort(
            Comic::query()
                ->with('latestChapter')
                ->search($term)
                ->format($format)
                ->genre($genre)
                ->when($status > 0, fn (Builder $query) => $query->where('status', $status)),
            $sort,
        )
            ->paginate(config('komik.per_page'))
            ->withQueryString();

        return view('comics.index', [
            'comics' => $comics,
            'genres' => GenreCatalog::options(),
            'term' => $term,
            'format' => $format,
            'genre' => $genre,
            'status' => $status,
            'sort' => $sort,
            'total' => $comics->total(),
        ]);
    }

    public function show(Request $request, Comic $comic): View
    {
        $order = $request->query('order') === 'asc' ? 'asc' : 'desc';

        $chapters = $comic->chapters()
            ->orderBy('number', $order)
            ->paginate(config('komik.chapter_per_page'))
            ->withQueryString();

        $bookmarked = false;
        $progress = null;
        $liked = false;

        if ($request->user()) {
            $bookmarked = $comic->bookmarks()
                ->where('user_id', $request->user()->id)
                ->exists();

            $liked = $comic->likes()
                ->where('user_id', $request->user()->id)
                ->exists();

            $progress = ReadingProgress::query()
                ->with('chapter')
                ->where('user_id', $request->user()->id)
                ->where('comic_id', $comic->id)
                ->first();
        }

        $comments = $comic->comments()
            ->with(['user', 'replies.user'])
            ->whereNull('parent_id')
            ->latest()
            ->limit(30)
            ->get();

        $commentCount = $comic->comments()->count();

        $related = Comic::query()
            ->with('latestChapter')
            ->where('comics.id', '!=', $comic->id)
            ->when($comic->genre_slugs, function (Builder $query) use ($comic) {
                $query->where(function (Builder $query) use ($comic) {
                    foreach ((array) $comic->genre_slugs as $slug) {
                        $query->orWhereJsonContains('genre_slugs', $slug);
                    }
                });
            })
            ->orderByDesc('views')
            ->limit(6)
            ->get();

        if ($related->isEmpty()) {
            $related = Comic::query()
                ->with('latestChapter')
                ->where('comics.id', '!=', $comic->id)
                ->orderByDesc('views')
                ->limit(6)
                ->get();
        }

        return view('comics.show', compact(
            'comic', 'chapters', 'bookmarked', 'progress', 'related', 'order', 'liked', 'comments', 'commentCount',
        ));
    }

    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'popular' => $query->orderByDesc('views'),
            'rating' => $query->orderByDesc('rating')->orderByDesc('views'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('latest_chapter_at')->orderByDesc('updated_at'),
        };
    }
}
