<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Comic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    public function toggle(Request $request, Comic $comic): JsonResponse|RedirectResponse
    {
        $bookmark = Bookmark::query()
            ->where('user_id', $request->user()->id)
            ->where('comic_id', $comic->id)
            ->first();

        if ($bookmark) {
            $bookmark->delete();
            $bookmarked = false;
            $message = 'Dihapus dari bookmark.';
        } else {
            Bookmark::create([
                'user_id' => $request->user()->id,
                'comic_id' => $comic->id,
            ]);
            $bookmarked = true;
            $message = 'Ditambahkan ke bookmark.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'bookmarked' => $bookmarked,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }
}
