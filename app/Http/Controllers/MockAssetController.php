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

    public function gt(string $gt, string $track, string $file)
    {
        abort_unless(in_array($gt, ['gt09', 'gt10', 'gt11'], true)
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
        abort_unless((bool) preg_match('/\.(png|jpe?g|gif|webp|svg)\z/i', $path) && is_file($path), 404);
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
