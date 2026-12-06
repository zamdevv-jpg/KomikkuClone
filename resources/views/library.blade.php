@extends('layouts.app')

@section('title', 'Library saya — ManhwaDex')

@section('content')
    <div class="container page-head">
        <div>
            <span class="section-kicker">Koleksi pribadi</span>
            <h1>Library saya</h1>
            <p class="page-head__sub">Halo, {{ auth()->user()->name }}. Semua komik simpanan dan riwayat bacaan Anda ada di sini.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('comics.index') }}" class="button button--ghost button--sm">Cari komik baru</a>
        </div>
    </div>

    <div class="container">
        <div class="tabs" data-tabs>
            <div class="tab-list" role="tablist" aria-label="Library">
                <button type="button" class="tab is-active" role="tab" aria-selected="true" data-tab-target="tab-bookmarks">
                    Bookmark
                    <span class="tab__count">{{ $bookmarks->total() }}</span>
                </button>
                <button type="button" class="tab" role="tab" aria-selected="false" data-tab-target="tab-history">
                    Riwayat baca
                    <span class="tab__count">{{ $history->count() }}</span>
                </button>
            </div>

            <div class="tab-panel" id="tab-bookmarks" data-tab-panel role="tabpanel">
                @if ($bookmarks->isNotEmpty())
                    <div class="comic-grid comic-grid--catalog">
                        @foreach ($bookmarks as $bookmark)
                            @if ($bookmark->comic)
                                <div class="bookmark-item">
                                    <x-comic-card :comic="$bookmark->comic" />
                                    <form method="POST" action="{{ route('bookmarks.toggle', $bookmark->comic) }}" class="bookmark-remove">
                                        @csrf
                                        <button type="submit" class="icon-button icon-button--danger" aria-label="Hapus {{ $bookmark->comic->title }} dari bookmark" title="Hapus dari bookmark">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    {{ $bookmarks->links('partials.pagination') }}
                @else
                    <div class="empty-state">
                        <span class="empty-state__icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 4.75A1.75 1.75 0 0 1 7.75 3h8.5A1.75 1.75 0 0 1 18 4.75V21l-6-3.6L6 21V4.75Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                        </span>
                        <h2>Belum ada bookmark</h2>
                        <p>Simpan komik favorit Anda agar mudah ditemukan kembali.</p>
                        <a href="{{ route('comics.index') }}" class="button button--primary button--sm">Jelajahi komik</a>
                    </div>
                @endif
            </div>

            <div class="tab-panel" id="tab-history" data-tab-panel role="tabpanel" hidden>
                @if ($history->isNotEmpty())
                    <div class="history-list">
                        @foreach ($history as $entry)
                            @if ($entry->comic && $entry->chapter)
                                @php
                                    $percent = $entry->total_pages > 0
                                        ? min(100, max(2, (int) round(((int) $entry->page / (int) $entry->total_pages) * 100)))
                                        : 0;
                                @endphp
                                <a class="history-row" href="{{ route('chapters.show', [$entry->comic, chapter_number($entry->chapter->number)]) }}?page={{ $entry->page }}">
                                    <img src="{{ comic_img($entry->comic->cover) }}" alt="" loading="lazy">
                                    <div class="history-row__body">
                                        <strong>{{ $entry->comic->title }}</strong>
                                        <span>{{ $entry->chapter->label }} · halaman {{ $entry->page }} dari {{ $entry->total_pages ?: '?' }}</span>
                                        <div class="progress-track"><span style="width: {{ $percent }}%"></span></div>
                                    </div>
                                    <span class="button button--ghost button--sm">Lanjutkan</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="empty-state">
                        <span class="empty-state__icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                        </span>
                        <h2>Belum ada riwayat</h2>
                        <p>Mulai membaca komik dan progres Anda akan tercatat otomatis di sini.</p>
                        <a href="{{ route('home') }}" class="button button--primary button--sm">Temukan komik</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
