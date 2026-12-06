# ManhwaDex

Situs baca komik (manhwa, manga, manhua) berbahasa Indonesia. Dibangun dengan **Laravel 13**, **Blade + CSS/JS tanpa build step**, dan **PostgreSQL (Supabase)** sebagai basis data. Katalog diambil dari tiga sumber: **Shinigami Scans**, **Komiku**, dan **Ikiru**.

Tampilan mengadaptasi *konsep* tata letak situs komik modern: panel navy gelap, aksen biru elektrik, judul kapital bergaya condensed, hero "Unggulan", rail "Komik Trending", sidebar peringkat "Komik Populer", dan grid "Update Komik Terbaru".

> Seluruh judul, gambar, dan chapter tetap milik masing-masing sumber dan penerbit aslinya. Proyek ini dibuat untuk pembelajaran.

---

## Fitur

- **Beranda dua kolom** — hero unggulan, rail trending, grid update terbaru, rekomendasi per format, sidebar peringkat populer + genre.
- **Katalog & filter** — pencarian judul, filter format/genre/status, urutan terbaru/populer/rating/A-Z, paginasi.
- **Halaman detail** — statistik, sinopsis yang bisa dibuka-tutup, daftar chapter (urut naik/turun), komik serupa, label sumber.
- **Reader** — gambar dimuat berurutan, progres baca tersimpan otomatis, navigasi keyboard, pilihan lebar halaman, pilih chapter.
- **Tiga sumber data** — Shinigami Scans (API), Komiku (scraping HTML), Ikiru (data Inertia).
- **Deduplikasi lintas sumber** — judul yang sama tidak pernah disimpan atau ditampilkan dua kali.
- **Login Google** — OAuth 2.0 lewat Laravel Socialite, bisa ditautkan ke akun email yang sudah ada.
- **Akun & library** — registrasi/login email, pengaturan profil (nama, username, avatar, kata sandi), bookmark, riwayat baca.
- **Interaksi** — komentar + balasan di halaman detail dan reader, suka komik, hapus komentar sendiri (admin bisa menghapus semua).
- **Proxy gambar opsional** — mengambil gambar lewat aplikasi dan menyimpannya di cache lokal (allowlist domain).

---

## Kebutuhan

- PHP **8.3+** (diuji pada 8.4)
- Composer 2
- Ekstensi PHP: `pdo_pgsql` (untuk Supabase), `pdo_sqlite` (opsional untuk demo lokal), `curl`, `mbstring`, `openssl`, `dom`/`libxml` (untuk scraping Komiku)
- Proyek Supabase (gratis) — atau SQLite untuk mencoba cepat
- Kredensial Google OAuth (opsional, hanya jika ingin login Google aktif)

---

## Menjalankan secara lokal (SQLite)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # Windows: type nul > database\database.sqlite
php artisan migrate
php artisan storage:link
php artisan comics:sync --pages=1 --per-page=12 --top=6
php artisan comics:import-source komiku
php artisan comics:import-source ikiru
php artisan serve
```

Buka `http://127.0.0.1:8000`.

---

## Menghubungkan Supabase (PostgreSQL)

1. Buat proyek di [supabase.com](https://supabase.com), lalu buka **Project Settings → Database**.
2. Salin **Connection string → Session pooler** (IPv4-friendly, port `5432`).
3. Isi blok database di `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.xxxxxxxxxxxxxxxxxxxx
DB_PASSWORD=password-proyek-anda
DB_SSLMODE=require
```

`DB_USERNAME` untuk pooler berbentuk `postgres.<project-ref>`, bukan sekadar `postgres`.

4. Jalankan migrasi dan isi katalog:

```bash
php artisan config:clear
php artisan migrate --force
php artisan comics:sync --pages=2 --per-page=24 --top=30
php artisan comics:import-source komiku
php artisan comics:import-source ikiru
```

Catatan:

- Gunakan **session pooler (5432)** untuk migrasi. **Transaction pooler (6543)** tidak mendukung prepared statement/sesi yang dibutuhkan sebagian operasi.
- Jika koneksi ditolak dari jaringan IPv4, session pooler adalah pilihan yang tepat.
- Untuk produksi, jalankan `php artisan migrate` saat deploy dan command impor lewat scheduler/cron.

---

## Login Google (OAuth)

1. Buka [Google Cloud Console](https://console.cloud.google.com/apis/credentials) → **Create Credentials → OAuth client ID**.
2. Pilih tipe **Web application**.
3. Tambahkan **Authorized redirect URI**:
   - Lokal: `http://localhost:8000/auth/google/callback`
   - Produksi: `https://domain-anda.com/auth/google/callback`
4. Salin Client ID & Client Secret ke `.env`:

```env
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxxxxxxxxxxxxxxxxxxxxx
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

5. Jalankan `php artisan config:clear`.

Jika kredensial kosong, tombol Google tetap tampil tetapi akan kembali ke halaman masuk dengan pesan bahwa login Google belum dikonfigurasi. Akun Google yang emailnya sudah terdaftar akan ditautkan otomatis (`google_id` diisi), dan pengguna bisa membuat kata sandi lewat halaman **Pengaturan** (`password_set=false` → `true`).

---

## Deduplikasi lintas sumber

Setiap judul dinormalisasi menjadi `title_key` (huruf kecil, tanpa tanda baca, awalan "Komik/Manga/Manhwa/Manhua" dan akhiran "Sub Indo" dibuang). Kolom `comics.title_key` diberi indeks unik.

Saat impor:

1. Cocokkan `source_url` terlebih dahulu (memperbarui judul yang sama dari sumber yang sama).
2. Jika tidak ada, cocokkan `title_key`.
3. Jika judul sudah ada dari sumber lain, judul **dilewati** (tidak digabung, tidak diduplikasi).

Contoh yang sudah terverifikasi: `Nano Machine` dan `Pick Me Up` dari Komiku dilewati karena sudah ada di Shinigami; `Solo Leveling` dan `One Piece` dari Ikiru dilewati karena sudah diimpor dari Komiku.

Daftar judul yang diimpor per sumber dikurasi di `config/komik.php`:

```php
'sources' => [
    'komiku' => ['slugs' => [...]],
    'ikiru' => ['slugs' => [...]],
],
```

Tambahkan slug halaman detail ke daftar tersebut, atau impor satu per satu dengan `--slug`.

---

## Perintah penting

```bash
php artisan comics:sync --pages=2 --per-page=24 --top=30   # Shinigami
php artisan comics:sync --no-chapters
php artisan comics:import <manga-uuid>                     # satu judul Shinigami
php artisan comics:import-source komiku                    # semua slug kurasi Komiku
php artisan comics:import-source ikiru                     # semua slug kurasi Ikiru
php artisan comics:import-source komiku --slug=lookism     # satu judul
php artisan comics:import-source ikiru --limit=3 --no-chapters
php artisan migrate
php artisan storage:link
php artisan schedule:work                                  # sinkronisasi tiap jam
```

Jadwal sinkronisasi didefinisikan di `routes/console.php`: `comics:sync --pages=2 --top=30` tiap jam, lalu `comics:import-source komiku` (02:15) dan `comics:import-source ikiru` (02:45) setiap hari, semuanya `withoutOverlapping`.

---

## Konfigurasi tambahan

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `SHINIGAMI_API_URL` | `https://api.shngm.io/v1` | Basis API Shinigami |
| `SHINIGAMI_SITE_URL` | `https://11.shinigami.asia` | Situs Shinigami (untuk kredit/tautan) |
| `SHINIGAMI_TIMEOUT` | `20` | Timeout request API (detik) |
| `SHINIGAMI_USER_AGENT` | `ManhwaDex/1.0` | User-Agent untuk API dan scraping |
| `COMIC_IMAGE_PROXY` | `true` | `false` = hotlink langsung ke CDN sumber (lebih cepat untuk demo lokal) |
| `COMIC_IMAGE_CACHE_DAYS` | `30` | Umur cache proxy gambar |
| `COMIC_ADMIN_EMAIL` | _(kosong)_ | Email yang boleh menghapus komentar siapa pun |
| `GOOGLE_CLIENT_ID` | _(kosong)_ | Client ID Google OAuth |
| `GOOGLE_CLIENT_SECRET` | _(kosong)_ | Client Secret Google OAuth |
| `GOOGLE_REDIRECT_URI` | `http://localhost:8000/auth/google/callback` | Redirect URI Google OAuth |

Proxy gambar hanya menerima URL dari `assets.shngm.id`, `img.shngm.id`, `thumbnail.komiku.org`, `thumbnail.komiku.to`, dan `img.komiku.org`; hasil cache disimpan di `storage/app/private/proxy`.

> Saat memakai `php artisan serve`, server berjalan single-thread sehingga proxy gambar bisa terasa lambat pada muatan pertama. Untuk demo lokal, set `COMIC_IMAGE_PROXY=false`.

---

## Struktur singkat

```
app/
  Console/Commands/          comics:sync, comics:import, comics:import-source
  Http/Controllers/          Home, Comic, Chapter, Bookmark, Library, Auth,
                             GoogleAuth, Settings, Comment, Like, ImageProxy
  Models/                    Comic, Chapter, Bookmark, ReadingProgress, User,
                             Comment, ComicLike
  Services/Shinigami/        ShinigamiClient, ComicSyncService
  Services/Sources/          KomikuScraper, IkiruScraper, SourceSyncService,
                             ChapterPageResolver
  Support/                   helper (comic_img, chapter_number, relative_time),
                             GenreCatalog, TitleKey
config/komik.php             katalog sumber, slug kurasi, allowlist gambar, admin
public/css/app.css           seluruh tema navy/biru
public/js/app.js             tab, bookmark, suka, komentar, pengaturan, progres baca
resources/views/             layout, partial, komponen kartu, halaman
routes/web.php               rute publik + auth + komentar + suka + progres
routes/console.php           jadwal sinkronisasi
```

### Sumber data

| Sumber | Metode | Halaman chapter |
| --- | --- | --- |
| Shinigami Scans | API JSON `api.shngm.io` | `/chapter/detail/{chapter_id}` (lazy, disimpan di `chapters.pages`) |
| Komiku | Scraping HTML `komiku.org` (Symfony DomCrawler) | `#Baca_Komik img` |
| Ikiru | Data Inertia `data-page` di `ikiru.my` | `chapter.images[*].image_path` |

Halaman chapter diambil *lazy* saat pertama kali dibuka, lalu disimpan di kolom `chapters.pages` (JSON) agar kunjungan berikutnya instan. Setiap chapter menyimpan `source` sehingga resolver memilih loader yang tepat.

---

## Lisensi

Kode aplikasi: MIT. Konten komik bukan milik proyek ini — lihat kredit sumber di footer aplikasi.
