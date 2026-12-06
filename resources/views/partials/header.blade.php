<header class="site-header" data-header>
    <div class="container header-inner">
        <a href="{{ route('home') }}" class="brand" aria-label="ManhwaDex — beranda">
            <span class="brand-mark" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v15H6.5A2.5 2.5 0 0 0 4 20.5V5.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                    <path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H19v3H6.5A2.5 2.5 0 0 1 4 20.5Z" fill="currentColor" opacity=".55"/>
                    <path d="M8.5 7.5h6M8.5 10.5h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="brand-name">Manhwa<em>Dex</em></span>
        </a>

        <nav class="site-nav" id="site-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}">Beranda</a>
            <a href="{{ route('comics.index') }}" class="nav-link {{ request()->routeIs('comics.index') && ! request('format') ? 'is-active' : '' }}">Jelajah</a>
            <a href="{{ route('comics.index', ['format' => 'manhwa']) }}" class="nav-link hide-md {{ request('format') === 'manhwa' ? 'is-active' : '' }}">Manhwa</a>
            <a href="{{ route('comics.index', ['format' => 'manga']) }}" class="nav-link hide-md {{ request('format') === 'manga' ? 'is-active' : '' }}">Manga</a>
            <a href="{{ route('comics.index', ['format' => 'manhua']) }}" class="nav-link hide-md {{ request('format') === 'manhua' ? 'is-active' : '' }}">Manhua</a>
            <a href="{{ route('library') }}" class="nav-link {{ request()->routeIs('library') ? 'is-active' : '' }}">Library</a>
        </nav>

        <form class="header-search" action="{{ route('comics.index') }}" method="GET" role="search">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/>
                <path d="m16.2 16.2 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            <input type="search" name="q" value="{{ request()->routeIs('comics.index') ? request('q') : '' }}" placeholder="Cari judul komik..." aria-label="Cari komik">
        </form>

        <div class="header-actions">
            @auth
                <a href="{{ route('library') }}" class="icon-button hide-sm" title="Bookmark saya" aria-label="Bookmark saya">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M6 4.75A1.75 1.75 0 0 1 7.75 3h8.5A1.75 1.75 0 0 1 18 4.75V21l-6-3.6L6 21V4.75Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                    </svg>
                </a>
                <details class="user-menu">
                    <summary class="user-menu__trigger" aria-label="Menu akun">
                        <x-user-avatar :user="auth()->user()" />
                    </summary>
                    <div class="user-menu__panel">
                        <div class="user-menu__meta">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>{{ auth()->user()->handle }} · {{ auth()->user()->email }}</span>
                        </div>
                        <a href="{{ route('library') }}">Bookmark saya</a>
                        <a href="{{ route('settings.edit') }}">Pengaturan akun</a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit">Keluar</button>
                        </form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" class="button button--ghost button--sm hide-sm">Masuk</a>
                <a href="{{ route('register') }}" class="button button--primary button--sm">Daftar</a>
            @endauth

            <button class="icon-button menu-toggle" type="button" data-menu-toggle aria-label="Buka menu" aria-expanded="false" aria-controls="mobile-panel">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
    </div>

    <div class="mobile-panel" id="mobile-panel" data-mobile-panel hidden>
        <div class="container">
            <form class="mobile-search" action="{{ route('comics.index') }}" method="GET" role="search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.8"/>
                    <path d="m16.2 16.2 4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                <input type="search" name="q" value="{{ request()->routeIs('comics.index') ? request('q') : '' }}" placeholder="Cari komik..." aria-label="Cari komik">
            </form>
            <nav class="mobile-nav" aria-label="Navigasi seluler">
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('comics.index') }}">Jelajah</a>
                <a href="{{ route('comics.index', ['format' => 'manhwa']) }}">Manhwa</a>
                <a href="{{ route('comics.index', ['format' => 'manga']) }}">Manga</a>
                <a href="{{ route('comics.index', ['format' => 'manhua']) }}">Manhua</a>
                <a href="{{ route('library') }}">Library</a>
                @auth
                    <a href="{{ route('settings.edit') }}">Pengaturan</a>
                @endauth
                @guest
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('register') }}">Daftar</a>
                @endguest
            </nav>
        </div>
    </div>
</header>
