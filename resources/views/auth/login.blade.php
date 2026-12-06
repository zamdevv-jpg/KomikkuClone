@extends('layouts.app')

@section('title', 'Masuk — ManhwaDex')

@section('content')
    <div class="auth-page container">
        <div class="auth-card">
            <span class="section-kicker">Selamat datang kembali</span>
            <h1>Masuk ke ManhwaDex</h1>
            <p class="auth-card__sub">Lanjutkan bacaan, simpan bookmark, dan ikut berdiskusi di setiap chapter.</p>

            @if ($errors->any())
                <div class="alert alert--error">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 7.5v5M12 16h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <a href="{{ route('auth.google') }}" class="button button--google button--block">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5a5.6 5.6 0 0 1-2.4 3.6v3h3.8c2.2-2 3.6-5 3.6-8.8Z"/>
                    <path fill="#34A853" d="M12 24c3.2 0 5.9-1.1 7.9-2.9l-3.8-3c-1.1.7-2.5 1.2-4.1 1.2-3.1 0-5.8-2.1-6.7-5H1.4v3.1A12 12 0 0 0 12 24Z"/>
                    <path fill="#FBBC05" d="M5.3 14.3a7.2 7.2 0 0 1 0-4.6V6.6H1.4a12 12 0 0 0 0 10.8l3.9-3.1Z"/>
                    <path fill="#EA4335" d="M12 4.8c1.8 0 3.4.6 4.6 1.8l3.4-3.4A11.6 11.6 0 0 0 12 0 12 12 0 0 0 1.4 6.6l3.9 3.1c.9-2.9 3.6-4.9 6.7-4.9Z"/>
                </svg>
                Masuk dengan Google
            </a>

            <div class="auth-divider"><span>atau masuk dengan email</span></div>

            <form method="POST" action="{{ route('login.store') }}" class="form">
                @csrf

                <label class="field">
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com">
                </label>

                <label class="field">
                    <span>Kata sandi</span>
                    <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </label>

                <label class="checkbox">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="button button--primary button--block">Masuk</button>
            </form>

            <p class="auth-card__foot">Belum punya akun? <a href="{{ route('register') }}">Daftar gratis</a></p>
        </div>

        <aside class="auth-aside">
            <div class="auth-aside__art" aria-hidden="true">
                <div class="stack-card stack-card--1"></div>
                <div class="stack-card stack-card--2"></div>
                <div class="stack-card stack-card--3"></div>
            </div>
            <h2>Baca tanpa kehilangan jejak</h2>
            <p>Progres bacaan tersimpan otomatis per chapter, jadi Anda bisa berhenti kapan saja dan melanjutkan tepat di halaman terakhir.</p>
            <ul class="check-list">
                <li>Bookmark komik favorit</li>
                <li>Komentar dan suka di tiap judul</li>
                <li>Lanjutkan dari halaman terakhir</li>
            </ul>
        </aside>
    </div>
@endsection
