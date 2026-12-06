<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\ReadingProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'comic_id' => ['required', 'uuid', 'exists:comics,id'],
            'chapter_id' => ['required', 'uuid', 'exists:chapters,id'],
            'page' => ['required', 'integer', 'min:1', 'max:100000'],
            'total_pages' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'completed' => ['nullable', 'boolean'],
        ]);

        $chapter = Chapter::query()
            ->where('comic_id', $data['comic_id'])
            ->whereKey($data['chapter_id'])
            ->firstOrFail();

        $progress = ReadingProgress::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'comic_id' => $chapter->comic_id,
            ],
            [
                'chapter_id' => $chapter->id,
                'page' => $data['page'],
                'total_pages' => $data['total_pages'] ?? $chapter->page_count,
                'completed' => (bool) ($data['completed'] ?? false),
            ],
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'page' => $progress->page,
                'completed' => $progress->completed,
            ]);
        }

        return back();
    }
}
