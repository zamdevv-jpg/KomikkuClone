<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ImageProxyController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse|Response
    {
        $url = (string) $request->query('u', '');

        abort_unless($this->isAllowed($url), 404);

        $hash = hash('sha256', $url);
        $extension = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], true) ? $extension : 'jpg';

        $path = "proxy/{$hash}.{$extension}";
        $disk = Storage::disk('local');
        $maxAge = (int) config('komik.image_cache_days', 30);

        $isStale = $disk->exists($path)
            && $disk->lastModified($path) < now()->subDays($maxAge)->getTimestamp();

        if (! $disk->exists($path) || $isStale) {
            try {
                $response = Http::timeout(30)
                    ->withoutRedirecting()
                    ->withHeaders([
                        'User-Agent' => (string) config('services.shinigami.user_agent'),
                        'Referer' => $this->refererFor($url),
                    ])
                    ->get($url);
            } catch (ConnectionException) {
                abort(502, 'Sumber gambar tidak dapat dihubungi.');
            }

            abort_unless($response->successful(), 502, 'Gambar tidak tersedia di sumber.');

            $finalHost = parse_url((string) $response->effectiveUri(), PHP_URL_HOST);

            abort_unless(in_array($finalHost, config('komik.image_hosts'), true), 502, 'Sumber gambar tidak dikenal.');

            $mime = (string) $response->header('Content-Type');

            abort_unless(str_starts_with($mime, 'image/'), 415, 'Konten bukan gambar.');

            $body = $response->body();

            abort_if(strlen($body) > (int) config('komik.image_max_bytes', 25 * 1024 * 1024), 413, 'Gambar terlalu besar.');

            $disk->put($path, $body);
        }

        $mime = $disk->mimeType($path) ?: 'image/jpeg';

        return response()->file($disk->path($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=2592000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isAllowed(string $url): bool
    {
        if (! str_starts_with($url, 'https://')) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $scheme = parse_url($url, PHP_URL_SCHEME);

        return $scheme === 'https'
            && is_string($host)
            && in_array($host, config('komik.image_hosts'), true)
            && ! str_contains($url, "\n")
            && ! str_contains($url, "\r");
    }

    private function refererFor(string $url): string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (str_contains($host, 'komiku')) {
            return 'https://komiku.org/';
        }

        return rtrim((string) config('komik.sources.shinigami.site', 'https://11.shinigami.asia'), '/').'/';
    }
}
