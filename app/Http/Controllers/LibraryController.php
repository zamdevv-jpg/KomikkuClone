<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $bookmarks = $user->bookmarks()
            ->with('comic.latestChapter')
            ->latest()
            ->paginate(18, ['*'], 'bookmarks_page')
            ->withQueryString();

        $history = $user->progresses()
            ->with(['comic.latestChapter', 'chapter'])
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get();

        return view('library', compact('bookmarks', 'history'));
    }
}
