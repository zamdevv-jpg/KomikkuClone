@props(['comic'])

<a href="{{ route('comics.show', $comic) }}" class="trend-card">
    <div class="trend-card__cover">
        @if ($comic->cover)
            <img src="{{ comic_img($comic->cover) }}" alt="Sampul {{ $comic->title }}" loading="lazy" decoding="async">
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
    </div>

    <h3 class="trend-card__title">{{ $comic->title }}</h3>

    <div class="trend-card__foot">
        <span class="chapter">
            @if ($comic->latestChapter || $comic->latest_chapter_number)
                Chapter {{ chapter_number($comic->latestChapter?->number ?? $comic->latest_chapter_number) }}
            @else
                {{ $comic->format_label }}
            @endif
        </span>
        <span>{{ relative_time($comic->latest_chapter_at) }}</span>
    </div>
</a>
