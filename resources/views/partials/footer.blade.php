<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v15H6.5A2.5 2.5 0 0 0 4 20.5V5.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                        <path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H19v3H6.5A2.5 2.5 0 0 1 4 20.5Z" fill="currentColor" opacity=".55"/>
                    </svg>
                </span>
                <span class="brand-name">Manhwa<em>Dex</em></span>
            </a>
            <p>Ruang baca manhwa, manga, dan manhua yang bersih, cepat, dan interaktif. Dibangun dengan Laravel dan Supabase.</p>
        </div>

        <div class="footer-col">
            <h4>Jelajahi</h4>
            <a href="{{ route('comics.index') }}">Semua komik</a>
            <a href="{{ route('comics.index', ['format' => 'manhwa']) }}">Manhwa</a>
            <a href="{{ route('comics.index', ['format' => 'manga']) }}">Manga</a>
            <a href="{{ route('comics.index', ['format' => 'manhua']) }}">Manhua</a>
        </div>

        <div class="footer-col">
            <h4>Akun</h4>
            @auth
                <a href="{{ route('library') }}">Bookmark</a>
                <a href="{{ route('settings.edit') }}">Pengaturan akun</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}">Masuk</a>
                <a href="{{ route('register') }}">Buat akun</a>
            @endauth
        </div>

        <div class="footer-col footer-source">
            <h4>Sumber konten</h4>
            <p>
                Data komik diambil dari
                <a href="https://11.shinigami.asia" target="_blank" rel="noopener noreferrer nofollow">Shinigami Scans</a>,
                <a href="https://komiku.org" target="_blank" rel="noopener noreferrer nofollow">Komiku</a>, dan
                <a href="https://ikiru.my" target="_blank" rel="noopener noreferrer nofollow">Ikiru</a>.
                ManhwaDex tidak mengklaim kepemilikan atas judul maupun gambar yang ditampilkan.
            </p>
        </div>
    </div>

    <div class="container footer-bottom">
        <span>&copy; {{ date('Y') }} ManhwaDex. Dibuat untuk pembelajaran.</span>
        <span class="footer-meta">Laravel {{ \Illuminate\Foundation\Application::VERSION }} · Supabase PostgreSQL</span>
    </div>
</footer>
