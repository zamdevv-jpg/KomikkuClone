@props(['comic', 'rank' => null, 'eager' => false])

<a href="{{ route('comics.show', $comic) }}" class="comic-card">
    <div class="comic-card__cover">
        @if ($comic->cover)
            <img src="{{ comic_img($comic->cover) }}" alt="Sampul {{ $comic->title }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">
        @else
            <div class="comic-card__placeholder">{{ mb_substr($comic->title, 0, 1) }}</div>
        @endif

        @if ($comic->format)
            <span class="badge-format">{{ $comic->format_label }}</span>
        @endif

        @if ($comic->rating > 0)
            <span class="badge-rating">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 3 2.7 5.9 6.3.7-4.7 4.3 1.3 6.1L12 16.9 6.4 20l1.3-6.1L3 9.6l6.3-.7L12 3Z"/></svg>
                {{ number_format($comic->rating, 1) }}
            </span>
        @endif

        @if ($rank)
            <span class="comic-card__rank">{{ $rank }}</span>
        @endif

        <span class="comic-card__hover">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 5v14l11-7L8 5Z" fill="currentColor"/></svg>
            Baca
        </span>
    </div>

    <div class="comic-card__body">
        <h3 class="comic-card__title">{{ $comic->title }}</h3>
        <div class="comic-card__meta">
            @if ($comic->latestChapter || $comic->latest_chapter_number)
                <span class="comic-card__chapter">Chapter {{ chapter_number($comic->latestChapter?->number ?? $comic->latest_chapter_number) }}</span>
                <span class="comic-card__time">{{ relative_time($comic->latest_chapter_at) }}</span>
            @else
                <span class="comic-card__format">{{ $comic->format_label }}</span>
                <span class="comic-card__time">{{ $comic->status_label }}</span>
            @endif
        </div>
    </div>
</a>
