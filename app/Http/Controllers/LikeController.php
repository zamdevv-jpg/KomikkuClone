<?php

namespace App\Http\Controllers;

use App\Models\Comic;
use App\Models\ComicLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LikeController extends Controller
{
    public function toggle(Request $request, Comic $comic): JsonResponse
    {
        $user = $request->user();

        $liked = DB::transaction(function () use ($comic, $user): bool {
            $like = ComicLike::query()
                ->where('comic_id', $comic->id)
                ->where('user_id', $user->id)
                ->first();

            if ($like) {
                $like->delete();
                $liked = false;
            } else {
                ComicLike::query()->create([
                    'comic_id' => $comic->id,
                    'user_id' => $user->id,
                ]);
                $liked = true;
            }

            $comic->forceFill(['likes_count' => $comic->likes()->count()])->save();

            return $liked;
        });

        return response()->json([
            'liked' => $liked,
            'likes_count' => $comic->refresh()->likes_count,
            'likes_label' => short_number($comic->likes_count),
            'message' => $liked ? 'Komik ditambahkan ke favorit.' : 'Suka dibatalkan.',
        ]);
    }
}
