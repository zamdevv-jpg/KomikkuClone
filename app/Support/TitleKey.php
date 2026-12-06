<?php

namespace App\Support;

use Illuminate\Support\Str;

class TitleKey
{
    /**
     * Buat kunci judul yang stabil untuk mendeteksi komik duplikat
     * lintas sumber (Shinigami, Komiku, Ikiru).
     */
    public static function make(?string $title): string
    {
        $value = html_entity_decode((string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = Str::ascii($value);
        $value = Str::lower($value);
        $value = str_replace('&', ' and ', $value);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '';
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        $value = preg_replace('/^(komik|manga|manhwa|manhua)\s+/', '', $value) ?? $value;
        $value = preg_replace('/\s+(sub indo|bahasa indonesia|indonesia|indo)$/', '', $value) ?? $value;

        return trim($value);
    }
}
