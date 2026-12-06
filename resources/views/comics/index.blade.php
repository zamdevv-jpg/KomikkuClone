@extends('layouts.app')

@section('title', 'Jelajah komik — ManhwaDex')
@section('description', 'Jelajahi katalog manhwa, manga, dan manhua. Filter berdasarkan genre, status, dan popularitas.')

@section('content')
    <div class="container page-head">
        <div>
            <span class="section-kicker">Katalog</span>
            <h1>Jelajah komik</h1>
            <p class="page-head__sub">
                {{ number_format($total, 0, ',', '.') }} judul ditemukan
                @if ($term !== '')
                    untuk &ldquo;{{ $term }}&rdquo;
                @endif
            </p>
        </div>

        <div class="page-head__actions">
            <a href="{{ route('comics.index', ['sort' => 'popular']) }}" class="button button--ghost button--sm">Terpopuler</a>
            <a href="{{ route('comics.index', ['sort' => 'rating']) }}" class="button button--ghost button--sm">Rating tertinggi</a>
        </div>
    </div>

    <div class="container">
        <div class="format-chips" role="navigation" aria-label="Filter format">
            @php
                $baseQuery = request()->except(['format', 'page']);
            @endphp
            <a href="{{ route('comics.index', $baseQuery) }}" class="chip {{ $format === '' ? 'is-active' : '' }}">Semua</a>
            @foreach (config('komik.formats') as $key => $label)
                <a href="{{ route('comics.index', array_merge($baseQuery, ['format' => $key])) }}"
                   class="chip {{ $format === $key ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        <form class="filter-bar" method="GET" action="{{ route('comics.index') }}" role="search">
            <label class="filter-search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/>
                    <path d="m16.2 16.2 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                <input type="search" name="q" value="{{ $term }}" placeholder="Cari judul atau judul alternatif..." aria-label="Cari komik">
            </label>

            <label class="select-field">
                <span>Genre</span>
                <select name="genre">
                    <option value="">Semua genre</option>
                    @foreach ($genres as $option)
                        <option value="{{ $option['slug'] }}" @selected($genre === $option['slug'])>{{ $option['name'] }}</option>
                    @endforeach
                </select>
            </label>

            <label class="select-field">
                <span>Status</span>
                <select name="status">
                    <option value="0">Semua status</option>
                    @foreach (config('komik.statuses') as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="select-field">
                <span>Urutkan</span>
                <select name="sort">
                    @foreach (config('komik.sorts') as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            @if ($format !== '')
                <input type="hidden" name="format" value="{{ $format }}">
            @endif

            <button class="button button--primary button--sm" type="submit">Terapkan</button>

            @if ($term !== '' || $format !== '' || $genre !== '' || $status > 0 || $sort !== 'latest')
                <a href="{{ route('comics.index') }}" class="button button--ghost button--sm">Reset</a>
            @endif
        </form>

        @if ($comics->isNotEmpty())
            <div class="comic-grid comic-grid--catalog">
                @foreach ($comics as $comic)
                    <x-comic-card :comic="$comic" />
                @endforeach
            </div>

            {{ $comics->links('partials.pagination') }}
        @else
            <div class="empty-state">
                <span class="empty-state__icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.6"/>
                        <path d="m16.2 16.2 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                    </svg>
                </span>
                <h2>Komik tidak ditemukan</h2>
                <p>Coba kata kunci lain atau longgarkan filter yang dipilih.</p>
                <a href="{{ route('comics.index') }}" class="button button--primary button--sm">Lihat semua komik</a>
            </div>
        @endif
    </div>
@endsection
