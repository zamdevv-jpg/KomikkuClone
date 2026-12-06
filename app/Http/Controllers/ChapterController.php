<?php

namespace App\Http\Controllers;

use App\Models\Comic;
use App\Models\ReadingProgress;
use App\Services\Sources\ChapterPageResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChapterController extends Controller
{
    public function show(Request $request, Comic $comic, ChapterPageResolver $resolver, string $number): View
    {
        $chapter = $comic->chapters()
            ->where('number', $number)
            ->firstOrFail();

        $error = null;

        try {
            $chapter = $resolver->ensure($chapter);
        } catch (\Throwable $exception) {
            report($exception);
            $error = 'Halaman chapter gagal dimuat dari sumber. Coba muat ulang beberapa saat lagi.';
        }

        $chapter->increment('view_count');

        $previous = $comic->chapters()
            ->where('number', '<', $chapter->number)
            ->orderByDesc('number')
            ->first();

        $next = $comic->chapters()
            ->where('number', '>', $chapter->number)
            ->orderBy('number')
            ->first();

        $allChapters = $comic->chapters()
            ->orderBy('number', 'asc')
            ->get(['id', 'number', 'title']);

        $progress = null;
        $liked = false;

        if ($request->user()) {
            $liked = $comic->likes()
                ->where('user_id', $request->user()->id)
                ->exists();

            $progress = ReadingProgress::query()
                ->where('user_id', $request->user()->id)
                ->where('comic_id', $comic->id)
                ->first();
        }

        $comments = $comic->comments()
            ->with(['user', 'replies.user'])
            ->where('chapter_id', $chapter->id)
            ->whereNull('parent_id')
            ->latest()
            ->limit(30)
            ->get();

        $commentCount = $comic->comments()->where('chapter_id', $chapter->id)->count();

        return view('chapters.show', compact(
            'comic', 'chapter', 'previous', 'next', 'allChapters', 'progress', 'error',
            'liked', 'comments', 'commentCount',
        ));
    }
}
