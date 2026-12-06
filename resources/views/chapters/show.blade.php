@extends('layouts.reader')

@section('title', $comic->title.' — '.$chapter->display_title.' — ManhwaDex')

@section('content')
    @php
        $pages = $chapter->pages ?? [];
        $pageCount = count($pages);
        $resumePage = $progress && $progress->chapter_id === $chapter->id ? $progress->page : 1;
        $prevUrl = $previous ? route('chapters.show', [$comic, chapter_number($previous->number)]) : null;
        $nextUrl = $next ? route('chapters.show', [$comic, chapter_number($next->number)]) : null;
    @endphp

    <div class="reader"
         data-reader
         data-comic-id="{{ $comic->id }}"
         data-chapter-id="{{ $chapter->id }}"
         data-total-pages="{{ $pageCount }}"
         data-progress-url="{{ route('progress.store') }}"
         data-prev-url="{{ $prevUrl }}"
         data-next-url="{{ $nextUrl }}"
         data-saved-page="{{ $resumePage }}"
         data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">

        <div class="reader-progress"><span data-read-progress style="width: 0%"></span></div>

        <header class="reader-bar">
            <div class="reader-bar__inner">
                <a href="{{ route('comics.show', $comic) }}" class="icon-button" aria-label="Kembali ke detail komik">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m15 6-6 6 6 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>

                <div class="reader-heading">
                    <a href="{{ route('comics.show', $comic) }}">{{ $comic->title }}</a>
                    <span>{{ $chapter->display_title }}</span>
                </div>

                <div class="reader-actions">
                    <label class="reader-select">
                        <span class="sr-only">Pilih chapter</span>
                        <select data-chapter-select>
                            @foreach ($allChapters as $item)
                                <option value="{{ route('chapters.show', [$comic, chapter_number($item->number)]) }}" @selected($item->id === $chapter->id)>
                                    {{ $item->label }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <button type="button" class="icon-button reader-width-toggle" data-width-toggle title="Ubah lebar gambar" aria-label="Ubah lebar gambar">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8v8m0-8 3 3m-3-3L1 11M20 8v8m0-8-3 3m3-3 3 3M3 4v16M21 4v16" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>

                    <a href="{{ $prevUrl ?? '#' }}" class="icon-button {{ $prevUrl ? '' : 'is-disabled' }}" aria-label="Chapter sebelumnya" @if (! $prevUrl) tabindex="-1" aria-disabled="true" @endif>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14.5 6-6 6 6 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>

                    <a href="{{ $nextUrl ?? '#' }}" class="icon-button {{ $nextUrl ? '' : 'is-disabled' }}" aria-label="Chapter berikutnya" @if (! $nextUrl) tabindex="-1" aria-disabled="true" @endif>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9.5 6 6 6-6 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                </div>
            </div>
        </header>

        @if ($error)
            <div class="reader-alert">
                <strong>Gagal memuat halaman.</strong>
                <span>{{ $error }}</span>
                <button type="button" class="button button--primary button--sm" onclick="window.location.reload()">Coba lagi</button>
            </div>
        @endif

        @if ($resumePage > 1)
            <div class="resume-bar">
                <span>Terakhir Anda berhenti di halaman {{ $resumePage }}.</span>
                <button type="button" class="button button--primary button--sm" data-resume>Lanjutkan</button>
            </div>
        @endif

        <div class="reader-pages" data-reader-pages>
            @forelse ($pages as $index => $page)
                <figure class="reader-page" id="page-{{ $index + 1 }}" data-page="{{ $index + 1 }}">
                    <img src="{{ comic_img($page) }}"
                         alt="Halaman {{ $index + 1 }} dari {{ $comic->title }} {{ $chapter->display_title }}"
                         loading="{{ $index < 2 ? 'eager' : 'lazy' }}"
                         decoding="async"
                         data-page-image>
                    <figcaption>{{ $index + 1 }} / {{ $pageCount }}</figcaption>
                </figure>
            @empty
                <div class="reader-empty">
                    <h2>Halaman tidak tersedia</h2>
                    <p>Chapter ini belum memiliki gambar. Coba beberapa saat lagi atau buka chapter lain.</p>
                    <a href="{{ route('comics.show', $comic) }}" class="button button--primary">Kembali ke daftar chapter</a>
                </div>
            @endforelse
        </div>

        @if ($pageCount > 0)
            <footer class="reader-footer">
                @if ($prevUrl)
                    <a href="{{ $prevUrl }}" class="button button--ghost">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m15 6-6 6 6 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        {{ $previous->label }}
                    </a>
                @else
                    <span></span>
                @endif

                <a href="{{ route('comics.show', $comic) }}" class="button button--glass">Daftar chapter</a>

                @if ($nextUrl)
                    <a href="{{ $nextUrl }}" class="button button--primary">
                        {{ $next->label }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                @else
                    <span class="reader-end">Chapter terakhir</span>
                @endif
            </footer>
        @endif

        <div class="reader-status" data-reader-status aria-live="polite">
            <span data-page-label>Halaman {{ $pageCount > 0 ? 1 : 0 }} / {{ $pageCount }}</span>
            @auth
                <span class="reader-status__saved" data-save-state>Progres tersimpan otomatis</span>
            @else
                <span class="reader-status__saved"><a href="{{ route('login') }}">Masuk</a> untuk menyimpan progres</span>
            @endauth
        </div>
    </div>

    <div class="container reader-comments">
        @include('partials.comments', ['chapter' => $chapter])
    </div>
@endsection
