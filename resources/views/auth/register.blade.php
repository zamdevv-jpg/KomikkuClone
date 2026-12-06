@extends('layouts.app')

@section('title', 'Daftar — ManhwaDex')

@section('content')
    <div class="auth-page container">
        <div class="auth-card">
            <span class="section-kicker">Bergabung</span>
            <h1>Buat akun baru</h1>
            <p class="auth-card__sub">Gratis, tanpa verifikasi email. Langsung simpan komik, beri suka, dan mulai berdiskusi.</p>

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
                Daftar dengan Google
            </a>

            <div class="auth-divider"><span>atau daftar dengan email</span></div>

            <form method="POST" action="{{ route('register.store') }}" class="form">
                @csrf

                <label class="field">
                    <span>Nama tampilan</span>
                    <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Nama Anda" maxlength="60">
                </label>

                <label class="field">
                    <span>Username <small>(opsional)</small></span>
                    <input type="text" name="username" value="{{ old('username') }}" autocomplete="username" placeholder="mis. pembaca_manhwa" maxlength="30" pattern="[A-Za-z0-9_.]+">
                </label>

                <label class="field">
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com">
                </label>

                <div class="field-row">
                    <label class="field">
                        <span>Kata sandi</span>
                        <input type="password" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter">
                    </label>

                    <label class="field">
                        <span>Ulangi kata sandi</span>
                        <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi kata sandi">
                    </label>
                </div>

                <button type="submit" class="button button--primary button--block">Daftar dan mulai baca</button>
            </form>

            <p class="auth-card__foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </div>

        <aside class="auth-aside">
            <div class="auth-aside__art" aria-hidden="true">
                <div class="stack-card stack-card--1"></div>
                <div class="stack-card stack-card--2"></div>
                <div class="stack-card stack-card--3"></div>
            </div>
            <h2>Semua bacaan di satu tempat</h2>
            <p>ManhwaDex menyatukan katalog manhwa, manga, dan manhua dari beberapa sumber dengan pembaca yang ringan serta progres otomatis.</p>
            <ul class="check-list">
                <li>Tanpa biaya dan tanpa iklan</li>
                <li>Komentar, suka, dan pengaturan profil</li>
                <li>Antarmuka responsif di ponsel</li>
            </ul>
        </aside>
    </div>
@endsection
