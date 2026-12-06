<?php

function comic_img(?string $url): ?string
{
    if (! $url) {
        return null;
    }

    if (! config('komik.image_proxy')) {
        return $url;
    }

    return route('image.proxy', ['u' => $url]);
}

function chapter_number(float|int|string|null $number): string
{
    if ($number === null) {
        return '-';
    }

    return rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');
}

function short_number(int|float|null $number): string
{
    $number = (int) $number;

    return match (true) {
        $number >= 1_000_000_000 => rtrim(rtrim(number_format($number / 1_000_000_000, 1, '.', ''), '0'), '.').'B',
        $number >= 1_000_000 => rtrim(rtrim(number_format($number / 1_000_000, 1, '.', ''), '0'), '.').'M',
        $number >= 1_000 => rtrim(rtrim(number_format($number / 1_000, 1, '.', ''), '0'), '.').'K',
        default => (string) $number,
    };
}

function relative_time(?DateTimeInterface $date): string
{
    if (! $date) {
        return '';
    }

    $diff = (int) abs(now()->diffInSeconds($date, false));

    return match (true) {
        $diff < 60 => 'baru saja',
        $diff < 3600 => intdiv($diff, 60).' mnt',
        $diff < 86400 => intdiv($diff, 3600).' jam',
        $diff < 604800 => intdiv($diff, 86400).' hr',
        $diff < 2592000 => intdiv($diff, 604800).' mgg',
        $diff < 31536000 => intdiv($diff, 2592000).' bln',
        default => intdiv($diff, 31536000).' thn',
    };
}
