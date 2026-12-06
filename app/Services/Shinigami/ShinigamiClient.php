<?php

namespace App\Services\Shinigami;

use App\Exceptions\ShinigamiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ShinigamiClient
{
    private string $baseUrl;

    private string $userAgent;

    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.shinigami.base_url'), '/');
        $this->userAgent = (string) config('services.shinigami.user_agent');
        $this->timeout = (int) config('services.shinigami.timeout', 20);
    }

    /**
     * Daftar komik dengan filter apa pun yang didukung sumber.
     *
     * @param  array<string, mixed>  $query
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function mangaList(array $query = []): array
    {
        return $this->request('manga/list', $query);
    }

    /**
     * @return array{data: array<string, mixed>, meta: array<string, mixed>}
     */
    public function mangaDetail(string $mangaId): array
    {
        return $this->request('manga/detail/'.$mangaId);
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function chapterList(string $mangaId, int $page = 1, int $pageSize = 200, string $order = 'desc'): array
    {
        return $this->request("chapter/{$mangaId}/list", [
            'page' => $page,
            'page_size' => $pageSize,
            'order' => $order,
        ]);
    }

    /**
     * @return array{data: array<string, mixed>, meta: array<string, mixed>}
     */
    public function chapterDetail(string $chapterId): array
    {
        return $this->request('chapter/detail/'.$chapterId);
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function top(string $filter = 'daily', int $page = 1, int $pageSize = 30): array
    {
        return $this->request('manga/top', [
            'filter' => $filter,
            'page' => $page,
            'page_size' => $pageSize,
        ]);
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function genres(): array
    {
        return $this->request('genre/list');
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{data: mixed, meta: array<string, mixed>}
     */
    public function request(string $path, array $query = []): array
    {
        try {
            $response = Http::baseUrl($this->baseUrl)
                ->acceptJson()
                ->timeout($this->timeout)
                ->retry(2, 350, function (\Throwable $exception, $request) {
                    return $exception instanceof ConnectionException
                        || ($request instanceof Response && $request->serverError());
                }, throw: false)
                ->withHeaders([
                    'User-Agent' => $this->userAgent,
                    'Referer' => (string) config('services.shinigami.site_url', 'https://11.shinigami.asia').'/',
                ])
                ->get(ltrim($path, '/'), $query);
        } catch (ConnectionException $exception) {
            throw ShinigamiException::unreachable($exception->getMessage(), $exception);
        }

        if ($response->failed()) {
            throw ShinigamiException::badResponse("HTTP {$response->status()} untuk {$path}");
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw ShinigamiException::badResponse("Payload bukan JSON untuk {$path}");
        }

        if (($payload['retcode'] ?? 0) !== 0) {
            throw ShinigamiException::badResponse(
                (string) ($payload['message'] ?? 'retcode tidak dikenal'),
            );
        }

        return [
            'data' => $payload['data'] ?? [],
            'meta' => $payload['meta'] ?? [],
        ];
    }
}
