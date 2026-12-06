@extends('layouts.app')

@section('title', $comic->title.' — ManhwaDex')
@section('description', Str::limit(strip_tags($comic->description ?? 'Baca '.$comic->title.' di ManhwaDex.'), 150))

@section('content')
    <section class="detail-hero">
        <div class="detail-hero__backdrop" style="background-image: url('{{ comic_img($comic->backdrop) }}')" aria-hidden="true"></div>
        <div class="detail-hero__veil" aria-hidden="true"></div>

        <div class="container detail-hero__inner">
            <div class="detail-cover">
                @if ($comic->cover)
                    <img src="{{ comic_img($comic->cover) }}" alt="Sampul {{ $comic->title }}">
                @endif
            </div>

            <div class="detail-info">
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Beranda</a>
                    <span>/</span>
                    <a href="{{ route('comics.index', ['format' => $comic->format]) }}">{{ $comic->format_label }}</a>
                    <span>/</span>
                    <span aria-current="page">{{ Str::limit($comic->title, 40) }}</span>
                </nav>

                <h1 class="detail-title">{{ $comic->title }}</h1>

                @if ($comic->alternative_title)
                    <p class="detail-alt">{{ $comic->alternative_title }}</p>
                @endif

                <div class="detail-stats">
                    <div class="stat">
                        <span class="stat__value">
                            @if ($comic->rating > 0)
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 3 2.7 5.9 6.3.7-4.7 4.3 1.3 6.1L12 16.9 6.4 20l1.3-6.1L3 9.6l6.3-.7L12 3Z"/></svg>
                            @endif
                            {{ number_format($comic->rating, 1) }}
                        </span>
                        <span class="stat__label">Rating</span>
                    </div>
                    <div class="stat">
                        <span class="stat__value">{{ short_number($comic->views) }}</span>
                        <span class="stat__label">Dibaca</span>
                    </div>
                    <div class="stat">
                        <span class="stat__value">{{ short_number($comic->bookmark_count) }}</span>
                        <span class="stat__label">Bookmark</span>
                    </div>
                    <div class="stat">
                        <span class="stat__value">{{ $comic->chapters()->count() }}</span>
                        <span class="stat__label">Chapter</span>
                    </div>
                    <div class="stat">
                        <span class="stat__value" data-like-count>{{ short_number($comic->likes_count) }}</span>
                        <span class="stat__label">Suka</span>
                    </div>
                </div>

                <div class="detail-tags">
                    <span class="pill pill--accent">{{ $comic->format_label }}</span>
                    <span class="pill">{{ $comic->status_label }}</span>
                    @if ($comic->release_year)
                        <span class="pill">{{ $comic->release_year }}</span>
                    @endif
                    @foreach ($comic->genres ?? [] as $index => $genre)
                        <a class="genre-chip" href="{{ route('comics.index', ['genre' => $comic->genre_slugs[$index] ?? '']) }}">{{ $genre }}</a>
                    @endforeach
                </div>

                <p class="detail-author">{{ $comic->author_line }}</p>

                <div class="detail-actions">
                    @if ($comic->latestChapter)
                        <a class="button button--primary button--lg" href="{{ route('chapters.show', [$comic, chapter_number($comic->latestChapter->number)]) }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 5v14l11-7L8 5Z" fill="currentColor"/></svg>
                            Baca chapter {{ chapter_number($comic->latestChapter->number) }}
                        </a>
                    @endif

                    @if ($progress?->chapter)
                        <a class="button button--glass button--lg" href="{{ route('chapters.show', [$comic, chapter_number($progress->chapter->number)]) }}?page={{ $progress->page }}">
                            Lanjutkan halaman {{ $progress->page }}
                        </a>
                    @endif

                    @auth
                        <button type="button"
                                class="button button--glass button--lg like-button {{ $liked ? 'is-active' : '' }}"
                                data-like-url="{{ route('comics.like', $comic) }}"
                                data-liked="{{ $liked ? 'true' : 'false' }}"
                                aria-pressed="{{ $liked ? 'true' : 'false' }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="{{ $liked ? 'currentColor' : 'none' }}" aria-hidden="true">
                                <path d="M12 20s-7-4.35-7-9.5A3.9 3.9 0 0 1 12 8a3.9 3.9 0 0 1 7 2.5C19 15.65 12 20 12 20Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            </svg>
                            <span data-like-label>{{ $liked ? 'Disukai' : 'Suka' }}</span>
                        </button>

                        <button type="button"
                                class="button button--glass button--lg bookmark-button {{ $bookmarked ? 'is-active' : '' }}"
                                data-bookmark-url="{{ route('bookmarks.toggle', $comic) }}"
                                data-bookmarked="{{ $bookmarked ? 'true' : 'false' }}"
                                aria-pressed="{{ $bookmarked ? 'true' : 'false' }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="{{ $bookmarked ? 'currentColor' : 'none' }}" aria-hidden="true">
                                <path d="M6 4.75A1.75 1.75 0 0 1 7.75 3h8.5A1.75 1.75 0 0 1 18 4.75V21l-6-3.6L6 21V4.75Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            </svg>
                            <span data-bookmark-label>{{ $bookmarked ? 'Tersimpan' : 'Bookmark' }}</span>
                        </button>
                    @else
                        <a class="button button--glass button--lg" href="{{ route('login') }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M12 20s-7-4.35-7-9.5A3.9 3.9 0 0 1 12 8a3.9 3.9 0 0 1 7 2.5C19 15.65 12 20 12 20Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            </svg>
                            Suka
                        </a>
                        <a class="button button--glass button--lg" href="{{ route('login') }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M6 4.75A1.75 1.75 0 0 1 7.75 3h8.5A1.75 1.75 0 0 1 18 4.75V21l-6-3.6L6 21V4.75Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            </svg>
                            Bookmark
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <div class="container detail-body">
        <div class="detail-main">
            <section class="panel">
                <div class="panel__head">
                    <h2>Sinopsis</h2>
                </div>
                <div class="synopsis is-collapsed" data-expand>
                    <p>{!! nl2br(e($comic->description ?: 'Belum ada deskripsi untuk komik ini.')) !!}</p>
                </div>
                <button type="button" class="text-link synopsis-toggle" data-expand-toggle>Selengkapnya</button>
            </section>

            <section class="panel" id="chapter-list">
                <div class="panel__head panel__head--split">
                    <div>
                        <h2>Daftar chapter</h2>
                        <p class="panel__sub">{{ $chapters->total() }} chapter tersedia</p>
                    </div>
                    <div class="panel__tools">
                        <span class="pill">{{ $order === 'desc' ? 'Terbaru dulu' : 'Terlama dulu' }}</span>
                        <a class="button button--ghost button--sm"
                           href="{{ route('comics.show', ['comic' => $comic, 'order' => $order === 'desc' ? 'asc' : 'desc']) }}">
                            Balik urutan
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 4v16m0 0-3-3m3 3 3-3M17 20V4m0 0-3 3m3-3 3 3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>
                </div>

                @if ($chapters->isNotEmpty())
                    <div class="chapter-grid">
                        @foreach ($chapters as $chapter)
                            <a class="chapter-row" href="{{ route('chapters.show', [$comic, chapter_number($chapter->number)]) }}">
                                <span class="chapter-row__num">{{ chapter_number($chapter->number) }}</span>
                                <span class="chapter-row__body">
                                    <span class="chapter-row__title">{{ $chapter->title ?: 'Chapter '.chapter_number($chapter->number) }}</span>
                                    <span class="chapter-row__meta">
                                        {{ $chapter->released_at?->translatedFormat('d M Y') ?? 'Baru' }}
                                        @if ($chapter->view_count > 0)
                                            · {{ short_number($chapter->view_count) }}x dibaca
                                        @endif
                                    </span>
                                </span>
                                <svg class="chapter-row__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        @endforeach
                    </div>

                    {{ $chapters->links('partials.pagination') }}
                @else
                    <div class="empty-state empty-state--compact">
                        <h3>Belum ada chapter</h3>
                        <p>Chapter untuk komik ini belum tersedia di sumber.</p>
                    </div>
                @endif
            </section>

            @include('partials.comments', ['chapter' => null])
        </div>

        <aside class="detail-side">
            <section class="panel">
                <div class="panel__head">
                    <h2>Informasi</h2>
                </div>
                <dl class="info-list">
                    <div><dt>Status</dt><dd>{{ $comic->status_label }}</dd></div>
                    <div><dt>Format</dt><dd>{{ $comic->format_label }}</dd></div>
                    <div><dt>Tahun</dt><dd>{{ $comic->release_year ?: '—' }}</dd></div>
                    <div><dt>Negara</dt><dd>{{ $comic->country_id ?: '—' }}</dd></div>
                    <div><dt>Penulis</dt><dd>{{ implode(', ', $comic->authors ?? []) ?: '—' }}</dd></div>
                    <div><dt>Artis</dt><dd>{{ implode(', ', $comic->artists ?? []) ?: '—' }}</dd></div>
                    <div><dt>Diperbarui</dt><dd>{{ $comic->latest_chapter_at?->translatedFormat('d M Y') ?? '—' }}</dd></div>
                    <div>
                        <dt>Sumber</dt>
                        <dd>
                            @if ($comic->source_href)
                                <a href="{{ $comic->source_href }}" target="_blank" rel="noopener noreferrer nofollow">{{ $comic->source_label }}</a>
                            @else
                                {{ $comic->source_label }}
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            @if ($related->isNotEmpty())
                <section class="panel">
                    <div class="panel__head">
                        <h2>Mirip dengan ini</h2>
                    </div>
                    <div class="side-list">
                        @foreach ($related as $item)
                            <a href="{{ route('comics.show', $item) }}" class="side-item">
                                <img src="{{ comic_img($item->cover) }}" alt="" loading="lazy">
                                <span>
                                    <strong>{{ $item->title }}</strong>
                                    <small>{{ $item->format_label }} · Ch. {{ chapter_number($item->latest_chapter_number) }}</small>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </aside>
    </div>
@endsection
