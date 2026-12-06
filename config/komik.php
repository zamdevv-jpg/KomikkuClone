<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sumber data komik
    |--------------------------------------------------------------------------
    */

    'source' => [
        'name' => 'Shinigami Scans',
        'site' => env('SHINIGAMI_SITE_URL', 'https://11.shinigami.asia'),
        'api' => env('SHINIGAMI_API_URL', 'https://api.shngm.io/v1'),
        'credit' => 'Seluruh judul, gambar, dan chapter berasal dari Shinigami Scans.',
    ],

    'admin_email' => env('COMIC_ADMIN_EMAIL', ''),

    /*
    |--------------------------------------------------------------------------
    | Katalog sumber
    |--------------------------------------------------------------------------
    |
    | Setiap sumber memiliki slug halaman detail yang dipakai oleh perintah
    | `php artisan comics:import-source`. Daftar ini juga menjadi kurasi awal
    | agar katalog tidak langsung dibanjiri ribuan judul.
    |
    */

    'sources' => [
        'shinigami' => [
            'name' => 'Shinigami Scans',
            'site' => env('SHINIGAMI_SITE_URL', 'https://11.shinigami.asia'),
            'credit' => 'Judul dan gambar dari Shinigami Scans.',
        ],
        'komiku' => [
            'name' => 'Komiku',
            'site' => 'https://komiku.org',
            'credit' => 'Judul dan gambar dari Komiku.',
            'slugs' => [
                'magic-emperor',
                'martial-peak',
                'lookism',
                'the-great-mage-returns-after-4000-years',
                'nano-machine',
                'pick-me-up',
                'the-beginning-after-the-end',
                'tomb-raider-king',
                'reincarnation-of-the-suicidal-battle-god',
                'solo-leveling-id',
                'komik-one-piece-indo',
            ],
        ],
        'ikiru' => [
            'name' => 'Ikiru',
            'site' => 'https://ikiru.my',
            'credit' => 'Judul dan gambar dari Ikiru.',
            'slugs' => [
                'solo-leveling',
                'apotheosis',
                'i-randomly-have-a-new-career-every-week',
                'helmut-the-forsaken-child',
                'the-sword-emperors-path-to-namgung',
                'god-of-martial-arts',
                'sss-class-suicide-hunter',
                'reincarnated-as-an-aristocrat-with-an-appraisal-skill',
                'one-piece',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Proxy gambar
    |--------------------------------------------------------------------------
    |
    | Ketika diaktifkan, semua sampul dan halaman chapter diambil melalui
    | aplikasi lalu disimpan di cache lokal. Ini menjaga halaman tetap cepat
    | dan menghindari masalah hotlink.
    |
    */

    'image_proxy' => filter_var(env('COMIC_IMAGE_PROXY', true), FILTER_VALIDATE_BOOL),
    'image_cache_days' => (int) env('COMIC_IMAGE_CACHE_DAYS', 30),
    'image_max_bytes' => 25 * 1024 * 1024,
    'image_hosts' => [
        'assets.shngm.id',
        'img.shngm.id',
        'thumbnail.komiku.org',
        'thumbnail.komiku.to',
        'img.komiku.org',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tampilan
    |--------------------------------------------------------------------------
    */

    'per_page' => 24,
    'chapter_per_page' => 60,

    'formats' => [
        'manhwa' => 'Manhwa',
        'manga' => 'Manga',
        'manhua' => 'Manhua',
    ],

    'statuses' => [
        1 => 'Berjalan',
        2 => 'Tamat',
        3 => 'Hiatus',
    ],

    'sorts' => [
        'latest' => 'Terbaru',
        'popular' => 'Terpopuler',
        'rating' => 'Rating tertinggi',
        'title' => 'Judul A-Z',
    ],

];
