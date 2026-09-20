<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Http\Controllers;

use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the rebuilt official Telegram Web client (telegram-tt / Web A)
 * from the package's tgweb/dist static bundle.
 *
 * Registered via the Route::telegramWeb macro:
 *
 *     Route::telegramWeb();          // GET /tg/{path?}
 *     Route::telegramWeb('web/tg');  // custom prefix
 *
 * SPA fallback: any non-file path (no dot in the last segment) falls
 * back to index.html so client-side routing works. The route is
 * 404 when teleframe.telegram_web.enabled is false or the dist
 * directory does not exist.
 */
final class TelegramWebController
{
    /**
     * Map of file extensions to MIME types served from the bundle.
     *
     * @var array<string, string>
     */
    private static array $mimeMap = [
        'html' => 'text/html; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'mjs' => 'application/javascript; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'map' => 'application/json; charset=utf-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'mp3' => 'audio/mpeg',
        'ogg' => 'audio/ogg',
        'wav' => 'audio/wav',
        'wasm' => 'application/wasm',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'txt' => 'text/plain; charset=utf-8',
        'xml' => 'application/xml; charset=utf-8',
        'webmanifest' => 'application/manifest+json; charset=utf-8',
        'vtt' => 'text/vtt; charset=utf-8',
        'avif' => 'image/avif',
        'flac' => 'audio/flac',
        'm4a' => 'audio/mp4',
        'aac' => 'audio/aac',
    ];

    public function __invoke(?string $path = null): Response|BinaryFileResponse
    {
        if (! config('teleframe.telegram_web.enabled', false)) {
            return new Response('Telegram Web client is not enabled (set TELEGRAM_WEB_ENABLED=true).', 404);
        }

        $distPath = $this->resolveDistPath();

        if ($distPath === null || ! is_dir($distPath)) {
            return new Response('Telegram Web bundle not found (run tgweb/build.sh).', 404);
        }

        $requested = $path ?? 'index.html';
        $requested = ltrim($requested, '/');

        // Prevent directory traversal.
        if (str_contains($requested, '..')) {
            return new Response('Not found.', 404);
        }

        $resolved = realpath($distPath.DIRECTORY_SEPARATOR.$requested);

        if ($resolved !== false && str_starts_with($resolved, $distPath) && is_file($resolved)) {
            return $this->serveFile($resolved);
        }

        // SPA fallback: non-file request → index.html.
        $segments = explode('/', $requested);
        $last = end($segments);

        if (! str_contains($last, '.')) {
            $index = $distPath.DIRECTORY_SEPARATOR.'index.html';

            if (is_file($index)) {
                return $this->serveFile($index);
            }
        }

        return new Response('Not found.', 404);
    }

    private function serveFile(string $file): BinaryFileResponse
    {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = self::$mimeMap[$ext] ?? mime_content_type($file) ?: 'application/octet-stream';

        /** @var BinaryFileResponse $response */
        $response = response()->file($file, [
            'Content-Type' => $mime,
            'Cache-Control' => $ext === 'html'
                ? 'no-cache, no-store, must-revalidate'
                : 'public, max-age=31536000, immutable',
        ]);

        // Service workers must be served with no-store from the origin scope.
        if ($ext === 'js' && str_contains(basename($file), 'service-worker')) {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }

    private function resolveDistPath(): ?string
    {
        /** @var string|null $override */
        $override = config('teleframe.telegram_web.dist_path');

        if ($override !== null && $override !== '' && is_dir($override)) {
            return realpath($override);
        }

        // Default: package root / tgweb/dist  (package is vendor/merezarezaei/teleframe)
        $packageRoot = dirname(__DIR__, 4);
        $default = $packageRoot.DIRECTORY_SEPARATOR.'tgweb'.DIRECTORY_SEPARATOR.'dist';

        return is_dir($default) ? realpath($default) : null;
    }
}
