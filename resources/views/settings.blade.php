@extends('layouts.app')

@section('title', 'Pengaturan Akun — ManhwaDex')

@section('content')
    <div class="container settings-page">
        <div class="page-heading">
            <span class="section-kicker">Akun saya</span>
            <h1>Pengaturan profil</h1>
            <p>Ubah nama tampilan, username, email, foto profil, dan kata sandi Anda.</p>
        </div>

        @if ($errors->any())
            <div class="alert alert--error">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 7.5v5M12 16h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="settings-grid">
            <aside class="panel settings-profile">
                <x-user-avatar :user="$user" class="avatar avatar--xl" />
                <h2>{{ $user->name }}</h2>
                <p class="settings-profile__handle">{{ $user->handle }}</p>
                <p class="settings-profile__email">{{ $user->email }}</p>

                @if ($user->google_id)
                    <span class="pill pill--accent">Terhubung Google</span>
                @endif

                <dl class="settings-stats">
                    <div>
                        <dt>Komentar</dt>
                        <dd>{{ $user->comments()->count() }}</dd>
                    </div>
                    <div>
                        <dt>Suka</dt>
                        <dd>{{ $user->likes()->count() }}</dd>
                    </div>
                    <div>
                        <dt>Bookmark</dt>
                        <dd>{{ $user->bookmarks()->count() }}</dd>
                    </div>
                </dl>

                <a href="{{ route('library') }}" class="button button--glass button--block">Buka library saya</a>
            </aside>

            <div class="settings-main">
                <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="panel form">
                    @csrf
                    @method('PUT')

                    <div class="panel__head">
                        <h2>Informasi profil</h2>
                    </div>

                    <div class="settings-avatar-row">
                        <x-user-avatar :user="$user" class="avatar avatar--lg" />
                        <label class="field">
                            <span>Foto profil</span>
                            <input type="file" name="avatar" accept="image/*">
                            <small>JPG, PNG, WEBP, atau GIF. Maksimal 2 MB.</small>
                        </label>
                    </div>

                    <div class="field-row">
                        <label class="field">
                            <span>Nama tampilan</span>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="60" autocomplete="name">
                        </label>

                        <label class="field">
                            <span>Username</span>
                            <input type="text" name="username" value="{{ old('username', $user->username) }}" maxlength="30" pattern="[A-Za-z0-9_.]+" placeholder="pembaca_manhwa" autocomplete="username">
                        </label>
                    </div>

                    <label class="field">
                        <span>Email</span>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email">
                    </label>

                    <div class="panel__head settings-separator">
                        <h2>{{ $user->password_set ? 'Ganti kata sandi' : 'Buat kata sandi' }}</h2>
                    </div>

                    <p class="settings-note">
                        @if ($user->password_set)
                            Kosongkan kolom di bawah jika tidak ingin mengganti kata sandi.
                        @else
                            Akun ini masuk lewat Google. Buat kata sandi agar bisa login dengan email juga.
                        @endif
                    </p>

                    @if ($user->password_set)
                        <label class="field">
                            <span>Kata sandi saat ini</span>
                            <input type="password" name="current_password" autocomplete="current-password" placeholder="••••••••">
                        </label>
                    @endif

                    <div class="field-row">
                        <label class="field">
                            <span>Kata sandi baru</span>
                            <input type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter">
                        </label>

                        <label class="field">
                            <span>Ulangi kata sandi baru</span>
                            <input type="password" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi kata sandi">
                        </label>
                    </div>

                    <div class="settings-actions">
                        <button type="submit" class="button button--primary">Simpan perubahan</button>
                        <a href="{{ route('home') }}" class="button button--ghost">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
