@props(['comic', 'rank'])

<a href="{{ route('comics.show', $comic) }}" class="rank-item">
    <span class="rank-item__num">{{ str_pad((string) $rank, 2, '0', STR_PAD_LEFT) }}</span>

    <span class="rank-item__cover">
        @if ($comic->cover)
            <img src="{{ comic_img($comic->cover) }}" alt="" loading="lazy" decoding="async">
        @endif
    </span>

    <span class="rank-item__body">
        <strong>{{ $comic->title }}</strong>
        <span class="rank-item__meta">
            @if ($comic->latestChapter || $comic->latest_chapter_number)
                Ch. {{ chapter_number($comic->latestChapter?->number ?? $comic->latest_chapter_number) }}
            @else
                {{ $comic->format_label }}
            @endif
            @if ($comic->rating > 0)
                <span class="rating">
                    <svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 3 2.7 5.9 6.3.7-4.7 4.3 1.3 6.1L12 16.9 6.4 20l1.3-6.1L3 9.6l6.3-.7L12 3Z"/></svg>
                    {{ number_format($comic->rating, 1) }}
                </span>
            @endif
        </span>
    </span>
</a>
