@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan — ManhwaDex')

@section('content')
    <div class="container error-page">
        <span class="error-page__code">404</span>
        <h1>Halaman yang Anda cari tidak ada</h1>
        <p>Mungkin tautannya salah, atau komik dan chapter yang dimaksud sudah dipindahkan.</p>
        <div class="error-page__actions">
            <a href="{{ route('home') }}" class="button button--primary">Kembali ke beranda</a>
            <a href="{{ route('comics.index') }}" class="button button--ghost">Jelajahi komik</a>
        </div>
    </div>
@endsection
