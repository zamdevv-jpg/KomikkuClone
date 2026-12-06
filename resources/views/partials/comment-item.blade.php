@php($canDelete = auth()->check() && (auth()->id() === $comment->user_id || auth()->user()->isAdmin()))

<article class="comment" data-comment-id="{{ $comment->id }}">
    <x-user-avatar :user="$comment->user" />

    <div class="comment__body">
        <div class="comment__head">
            <strong>{{ $comment->user->name }}</strong>
            <span class="comment__handle">{{ $comment->user->handle }}</span>
            <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ relative_time($comment->created_at) }}</time>
        </div>

        <p class="comment__text">{{ $comment->body }}</p>

        <div class="comment__actions">
            @auth
                <button type="button"
                        class="text-link"
                        data-reply-to="{{ $comment->id }}"
                        data-reply-name="{{ $comment->user->name }}">Balas</button>
            @endauth

            @if ($canDelete)
                <button type="button"
                        class="text-link text-link--danger"
                        data-delete-url="{{ route('comments.destroy', $comment) }}">Hapus</button>
            @endif
        </div>

        <div class="comment__replies" data-replies>
            @foreach ($comment->replies as $reply)
                @include('partials.comment-item', ['comment' => $reply, 'isReply' => true])
            @endforeach
        </div>
    </div>
</article>
