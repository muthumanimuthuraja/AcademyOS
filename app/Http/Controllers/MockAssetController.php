<?php

namespace App\Http\Controllers;

/**
 * Serves question figures: GT-10 media bundled in resources, and images
 * extracted from DOCX/JSON imports into private storage under an
 * unguessable per-import UUID directory.
 */
class MockAssetController
{
    public function gt10(string $track, string $file)
    {
        return $this->gt('gt10', $track, $file);
    }

    public function gt09(string $track, string $file)
    {
        return $this->gt('gt09', $track, $file);
    }

    public function gt11(string $track, string $file)
    {
        return $this->gt('gt11', $track, $file);
    }

    public function gt12(string $track, string $file)
    {
        return $this->gt('gt12', $track, $file);
    }

    public function gt13(string $track, string $file)
    {
        return $this->gt('gt13', $track, $file);
    }

    public function gt14(string $track, string $file)
    {
        return $this->gt('gt14', $track, $file);
    }

    public function gt15(string $track, string $file)
    {
        return $this->gt('gt15', $track, $file);
    }

public function gt16(string $track, string $file)
    {
        return $this->gt('gt16', $track, $file);
    }

public function gt17(string $track, string $file)
    {
        return $this->gt('gt17', $track, $file);
    }

    public function fpot1(string $track, string $file)
    {
        return $this->gt('fpot1', $track, $file);
    }
    public function fpot2(string $track, string $file)
    {
        return $this->gt('fpot2', $track, $file);
    }

    public function gt(string $gt, string $track, string $file)
    {
        abort_unless(in_array($gt, ['gt01','gt02','gt03','gt04','gt05','gt06','gt07','gt08','gt09', 'gt10', 'gt11', 'gt12', 'gt13', 'gt14', 'gt15', 'gt16', 'gt17', 'fpot1', 'fpot2'], true)
            && in_array($track, ['jee', 'neet'], true), 404);

        return $this->serve(resource_path('question-banks/'.$gt.'/media/'.$track.'/'.$file));
    }

    public function imported(int $tenant, string $uuid, string $file)
    {
        abort_unless((bool) preg_match('/\A[0-9a-f-]{36}\z/i', $uuid), 404);

        return $this->serve(storage_path('app/private/mock-question-assets/'.$tenant.'/'.$uuid.'/'.$file));
    }

    private function serve(string $path)
    {
        if (!preg_match('/\.(png|jpe?g|gif|webp|svg)\z/i', $path) || !is_file($path)) {
            // Never let a browser/CDN cache a missing-figure 404: after
            // the file is restored the same URL must load (GT-11 Q4
            // stayed broken in the console from a cached 404).
            abort(404, '', ['Cache-Control' => 'no-store']);
        }
        $type = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png', 'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif', 'webp' => 'image/webp',
            'svg' => 'image/svg+xml', default => 'application/octet-stream',
        };

        return response()->file($path, [
            'Content-Type' => $type,
            'Cache-Control' => 'private, max-age=604800, immutable',
            'X-Content-Type-Options' => 'nosniff',
            // Bundled/imported SVG figures render as images only.
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
