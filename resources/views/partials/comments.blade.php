@php($chapter = $chapter ?? null)

<section class="panel comments"
         id="komentar"
         data-comments
         data-store-url="{{ route('comments.store', $comic) }}"
         data-comic-id="{{ $comic->id }}"
         data-chapter-id="{{ $chapter?->id }}">
    <div class="panel__head panel__head--split">
        <div>
            <h2>Komentar</h2>
            <p class="panel__sub"><span data-comment-count>{{ $commentCount }}</span> komentar{{ $chapter ? ' di chapter ini' : '' }}</p>
        </div>
        @auth
            <span class="pill">Masuk sebagai {{ auth()->user()->handle }}</span>
        @endauth
    </div>

    @auth
        <form class="comment-form" data-comment-form>
            <div class="comment-form__avatar">
                <x-user-avatar :user="auth()->user()" />
            </div>
            <div class="comment-form__body">
                <div class="comment-form__reply" data-reply-chip hidden>
                    Membalas <strong data-reply-name></strong>
                    <button type="button" data-reply-cancel aria-label="Batalkan balasan">×</button>
                </div>
                <textarea name="body" rows="3" maxlength="1000" required placeholder="Tulis komentar, teori, atau reaksi Anda..." data-comment-input></textarea>
                <div class="comment-form__foot">
                    <span class="comment-form__hint" data-comment-hint>Bersikap sopan. Maksimal 1.000 karakter.</span>
                    <button type="submit" class="button button--primary button--sm" data-comment-submit>Kirim komentar</button>
                </div>
            </div>
        </form>
    @else
        <div class="comment-login">
            <p>Masuk untuk ikut berdiskusi, memberi suka, dan menyimpan komik favorit.</p>
            <a href="{{ route('login') }}" class="button button--primary button--sm">Masuk sekarang</a>
        </div>
    @endauth

    <div class="comment-list" data-comment-list>
        @forelse ($comments as $comment)
            @include('partials.comment-item', ['comment' => $comment])
        @empty
            <p class="comment-empty" data-comment-empty>Belum ada komentar. Jadilah yang pertama!</p>
        @endforelse
    </div>
</section>
