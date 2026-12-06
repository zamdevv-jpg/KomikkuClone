@extends('layouts.app')

@section('title', 'ManhwaDex — Baca manhwa, manga & manhua online')
@section('description', 'Baca komik terbaru: manhwa, manga, dan manhua dengan antarmuka baca yang bersih dan nyaman.')

@section('content')
    @if ($hero)
        <div class="hero-shell container">
            <section class="hero">
                <div class="hero__backdrop" style="background-image: url('{{ comic_img($hero->backdrop) }}')" aria-hidden="true"></div>
                <div class="hero__veil" aria-hidden="true"></div>

                <div class="hero__inner">
                    <a href="{{ route('comics.show', $hero) }}" class="hero__cover" aria-label="Lihat {{ $hero->title }}">
                        @if ($hero->cover)
                            <img src="{{ comic_img($hero->cover) }}" alt="Sampul {{ $hero->title }}" fetchpriority="high">
                        @endif
                    </a>

                    <div class="hero__content">
                        <span class="eyebrow">
                            <span class="eyebrow__dot"></span>
                            Unggulan
                        </span>

                        <h1 class="hero__title">{{ $hero->title }}</h1>

                        @if ($hero->alternative_title)
                            <p class="hero__alt">{{ $hero->alternative_title }}</p>
                        @endif

                        <div class="meta-row">
                            <span class="pill pill--accent">{{ $hero->format_label }}</span>
                            <span class="pill">{{ $hero->status_label }}</span>
                            @if ($hero->release_year)
                                <span class="meta-item">{{ $hero->release_year }}</span>
                            @endif
                            @if ($hero->rating > 0)
                                <span class="meta-item">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 3 2.7 5.9 6.3.7-4.7 4.3 1.3 6.1L12 16.9 6.4 20l1.3-6.1L3 9.6l6.3-.7L12 3Z"/></svg>
                                    {{ number_format($hero->rating, 1) }}
                                </span>
                            @endif
                            <span class="meta-item">{{ short_number($hero->views) }} pembaca</span>
                        </div>

                        @if ($hero->description)
                            <p class="hero__desc">{{ Str::limit(strip_tags($hero->description), 260) }}</p>
                        @endif

                        <div class="hero__actions">
                            @if ($hero->latestChapter)
                                <a class="button button--primary button--lg" href="{{ route('chapters.show', [$hero, chapter_number($hero->latestChapter->number)]) }}">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 5v14l11-7L8 5Z" fill="currentColor"/></svg>
                                    Baca chapter {{ chapter_number($hero->latestChapter->number) }}
                                </a>
                            @endif
                            <a class="button button--glass button--lg" href="{{ route('comics.show', $hero) }}">Lihat detail</a>
                        </div>

                        @if ($hero->genres)
                            <div class="hero__genres">
                                @foreach (array_slice($hero->genres, 0, 4) as $index => $genre)
                                    <a href="{{ route('comics.index', ['genre' => $hero->genre_slugs[$index] ?? '']) }}" class="genre-chip">{{ $genre }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    @else
        <section class="container empty-hero">
            <span class="eyebrow">Belum ada data</span>
            <h1>Perpustakaan masih kosong</h1>
            <p>Jalankan sinkronisasi untuk mengambil komik terbaru dari sumber, lalu muat ulang halaman ini.</p>
            <pre><code>php artisan comics:sync
php artisan comics:import-source komiku
php artisan comics:import-source ikiru</code></pre>
        </section>
    @endif

    <div class="container home-layout">
        <div class="home-main">
            @if ($trending->isNotEmpty())
                <section class="section" aria-labelledby="trending-title">
                    <div class="section-head">
                        <div>
                            <span class="section-kicker">Paling banyak dibaca</span>
                            <h2 id="trending-title">Komik trending</h2>
                        </div>
                        <a href="{{ route('comics.index', ['sort' => 'popular']) }}" class="text-link">
                            Lihat semua
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-5-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>

                    <div class="trend-rail" data-scroller>
                        @foreach ($trending as $comic)
                            <x-trend-card :comic="$comic" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($updates->isNotEmpty())
                <section class="section" aria-labelledby="updates-title">
                    <div class="section-head">
                        <div>
                            <span class="section-kicker">Baru dirilis</span>
                            <h2 id="updates-title">Update komik terbaru</h2>
                        </div>
                        <a href="{{ route('comics.index') }}" class="text-link">
                            Lihat semua
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-5-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>

                    <div class="comic-grid comic-grid--updates">
                        @foreach ($updates as $comic)
                            <x-comic-card :comic="$comic" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($recommended->isNotEmpty())
                <section class="section" aria-labelledby="recommended-title">
                    <div class="section-head">
                        <div>
                            <span class="section-kicker">Rating terbaik</span>
                            <h2 id="recommended-title">Rekomendasi</h2>
                        </div>
                        <a href="{{ route('comics.index', ['sort' => 'rating']) }}" class="text-link">
                            Semua rekomendasi
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-5-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>

                    <div class="tabs" data-tabs>
                        <div class="tab-list" role="tablist" aria-label="Filter format rekomendasi">
                            @foreach ($recommended as $format => $comics)
                                <button type="button"
                                        class="tab {{ $loop->first ? 'is-active' : '' }}"
                                        role="tab"
                                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                        data-tab-target="rec-{{ $format }}">
                                    {{ config("komik.formats.{$format}", ucfirst($format)) }}
                                </button>
                            @endforeach
                        </div>

                        @foreach ($recommended as $format => $comics)
                            <div class="tab-panel" id="rec-{{ $format }}" data-tab-panel role="tabpanel" @if (! $loop->first) hidden @endif>
                                <div class="comic-grid">
                                    @foreach ($comics as $comic)
                                        <x-comic-card :comic="$comic" />
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($updates->isEmpty() && $popular->isEmpty())
                <section class="section">
                    <div class="empty-state">
                        <span class="empty-state__icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v15H6.5A2.5 2.5 0 0 0 4 20.5V5.5Z" stroke="currentColor" stroke-width="1.6"/><path d="M8.5 7.5h6M8.5 10.5h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        </span>
                        <h2>Belum ada komik yang diimpor</h2>
                        <p>Jalankan perintah di bawah pada terminal proyek. Proses ini mengambil judul dan chapter terbaru dari sumber.</p>
                        <pre><code>php artisan comics:sync</code></pre>
                    </div>
                </section>
            @endif
        </div>

        <aside class="home-side">
            @if ($popular->isNotEmpty())
                <section class="panel" aria-labelledby="popular-title">
                    <div class="panel__head">
                        <h2 id="popular-title">Komik populer</h2>
                        <a href="{{ route('comics.index', ['sort' => 'popular']) }}" class="text-link">Semua</a>
                    </div>

                    <div class="rank-list">
                        @foreach ($popular as $comic)
                            <x-rank-item :comic="$comic" :rank="$loop->iteration" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if (! empty($genres))
                <section class="panel" aria-labelledby="genres-title">
                    <div class="panel__head">
                        <h2 id="genres-title">Genre</h2>
                    </div>

                    <div class="genre-grid">
                        @foreach ($genres as $option)
                            <a href="{{ route('comics.index', ['genre' => $option['slug']]) }}">{{ $option['name'] }}</a>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="panel panel--flat" aria-labelledby="stats-title">
                <div class="panel__head">
                    <h2 id="stats-title">Perpustakaan</h2>
                </div>

                <dl class="info-list">
                    <div><dt>Judul komik</dt><dd>{{ number_format($totalComics, 0, ',', '.') }}</dd></div>
                    <div><dt>Total chapter</dt><dd>{{ number_format($totalChapters, 0, ',', '.') }}</dd></div>
                    <div>
                        <dt>Sumber data</dt>
                        <dd>
                            <a href="{{ config('komik.sources.shinigami.site') }}" target="_blank" rel="noopener noreferrer nofollow">Shinigami</a>,
                            <a href="{{ config('komik.sources.komiku.site') }}" target="_blank" rel="noopener noreferrer nofollow">Komiku</a>,
                            <a href="{{ config('komik.sources.ikiru.site') }}" target="_blank" rel="noopener noreferrer nofollow">Ikiru</a>
                        </dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
@endsection
