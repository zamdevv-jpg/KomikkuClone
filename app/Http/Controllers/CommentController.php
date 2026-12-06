<?php

namespace App\Http\Controllers;

use App\Models\Comic;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Comic $comic): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1000'],
            'chapter_id' => ['nullable', 'uuid'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ]);

        $chapterId = $data['chapter_id'] ?? null;

        if ($chapterId && ! $comic->chapters()->whereKey($chapterId)->exists()) {
            abort(422, 'Chapter tidak cocok dengan komik ini.');
        }

        $parent = null;

        if (! empty($data['parent_id'])) {
            $parent = Comment::query()
                ->where('comic_id', $comic->id)
                ->whereKey($data['parent_id'])
                ->whereNull('parent_id')
                ->firstOrFail();
        }

        $comment = $comic->comments()->create([
            'user_id' => $request->user()->id,
            'chapter_id' => $chapterId,
            'parent_id' => $parent?->id,
            'body' => trim($data['body']),
        ]);

        $comment->load(['user', 'replies.user']);

        return response()->json([
            'message' => 'Komentar terkirim.',
            'comment' => $this->payload($comment, $request),
            'html' => view('partials.comment-item', ['comment' => $comment])->render(),
            'count' => $this->countFor($comic, $chapterId),
        ], 201);
    }

    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        $user = $request->user();

        abort_unless($comment->user_id === $user->id || $user->isAdmin(), 403);

        $comic = $comment->comic;
        $chapterId = $comment->chapter_id;

        $comment->delete();

        return response()->json([
            'message' => 'Komentar dihapus.',
            'count' => $comic ? $this->countFor($comic, $chapterId) : 0,
        ]);
    }

    private function countFor(Comic $comic, ?string $chapterId): int
    {
        return $comic->comments()
            ->when($chapterId, fn ($query) => $query->where('chapter_id', $chapterId))
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Comment $comment, Request $request): array
    {
        $user = $comment->user;

        return [
            'id' => $comment->id,
            'body' => $comment->body,
            'parent_id' => $comment->parent_id,
            'chapter_id' => $comment->chapter_id,
            'created_at' => relative_time($comment->created_at),
            'can_delete' => $request->user()?->id === $comment->user_id || $request->user()?->isAdmin(),
            'user' => [
                'name' => $user->name,
                'handle' => $user->handle,
                'avatar_url' => $user->avatar_url,
                'initial' => $user->initial,
            ],
        ];
    }
}
