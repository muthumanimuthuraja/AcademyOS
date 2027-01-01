<?php

namespace App\Http\Controllers;

/**
 * Serves PWA/KaTeX static files through Laravel.
 *
 * Production public_html only routes to academyos-current/public/index.php,
 * so files under public/ are NOT served directly by the web server and
 * /manifest.webmanifest, /sw.js, /icons/*, /vendor/katex/* all 404 live.
 * These routes stream them from public_path() instead.
 */
class PwaAssetController
{
    /**
     * Digital Asset Links for the Android TWA (in.simplifyconnect.twa).
     * Without this at /.well-known/assetlinks.json Android cannot verify
     * the app owns the domain and shows the browser bar (simplifyconnect.in)
     * on top of the app. Served by Laravel because public/* is not
     * directly web-accessible in production.
     */
    public function assetLinks()
    {
        return response()->json([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => 'in.simplifyconnect.twa',
                'sha256_cert_fingerprints' => [
                    'EE:50:12:6C:4A:60:18:82:23:15:E8:7E:2A:D7:1C:A8:BB:88:1A:50:1E:8F:0D:30:28:21:AB:77:26:9D:8D:EA',
                    'B4:93:D6:B6:D9:26:A1:04:88:8B:15:83:86:E9:1A:00:13:5D:C0:69:55:C6:5C:C2:46:55:9C:4A:2B:79:60:FE',
                    '08:D1:E2:73:D5:C1:5C:36:C4:1D:92:FA:E3:00:58:CF:FB:E2:7F:FF:DE:40:6B:87:86:24:8D:4D:0A:0C:A6:EA',
                    '3B:41:CC:6C:91:AF:D3:66:43:27:F3:1D:80:D8:19:D7:B7:F9:52:65:7F:16:BF:F3:10:E2:60:14:90:D1:6B:82',                    '0D:A4:0A:F2:60:48:10:FA:0A:E5:AF:14:11:B0:07:56:2E:BA:91:B7:8D:AE:FE:14:57:80:80:D1:9B:F9:A4:4C',
                ],
            ],
        ]], 200, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function manifest()
    {
        return $this->serve('manifest.webmanifest', 'application/manifest+json; charset=UTF-8',
            'public, max-age=3600');
    }

    public function serviceWorker()
    {
        return $this->serve('sw.js', 'text/javascript; charset=UTF-8', 'no-cache', [
            'Service-Worker-Allowed' => '/',
        ]);
    }

    public function pwaScript()
    {
        return $this->serve('pwa.js', 'text/javascript; charset=UTF-8', 'no-cache');
    }

    public function offline()
    {
        return $this->serve('offline.html', 'text/html; charset=UTF-8', 'public, max-age=3600');
    }

    public function icon(string $file)
    {
        return $this->serve('icons/'.$file, null, 'public, max-age=604800, immutable', [], 'icons');
    }

    public function katex(string $path)
    {
        return $this->serve('vendor/katex/'.$path, null,
            'public, max-age=604800, immutable', [], 'vendor/katex');
    }

    private function serve(string $relative, ?string $type, string $cache,
        array $extraHeaders = [], ?string $base = null)
    {
        $basePath = realpath(public_path($base ?? '.'));
        $path = realpath(public_path($relative));

        // Path traversal guard: resolved file must stay inside its base
        // directory (public/ for top-level files, icons/ or vendor/katex/
        // for the wildcard routes) and be a regular file.
        if ($basePath === false || $path === false || !is_file($path)
            || !str_starts_with($path, $basePath.DIRECTORY_SEPARATOR)) {
            abort(404, '', ['Cache-Control' => 'no-store']);
        }

        $type ??= match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'css' => 'text/css; charset=UTF-8',
            'js' => 'text/javascript; charset=UTF-8',
            'html' => 'text/html; charset=UTF-8',
            'json', 'webmanifest' => 'application/manifest+json; charset=UTF-8',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'ttf' => 'font/ttf',
            'txt', '' => 'text/plain; charset=UTF-8',
            default => null,
        };
        if ($type === null) {
            abort(404, '', ['Cache-Control' => 'no-store']);
        }

        return response()->file($path, array_merge([
            'Content-Type' => $type,
            'Cache-Control' => $cache,
            'X-Content-Type-Options' => 'nosniff',
        ], $extraHeaders));
    }
}
