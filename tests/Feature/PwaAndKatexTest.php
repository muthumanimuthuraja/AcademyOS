<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaAndKatexTest extends TestCase
{
    public function test_manifest_is_valid_and_icons_exist(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('Simplify Connect', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#0b142b', $manifest['theme_color']);
        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
        foreach ($manifest['icons'] as $icon) {
            // Cache-busted so phones drop the old damaged logo.
            $this->assertStringEndsWith('?v=3', $icon['src']);
            $path = public_path(ltrim(strtok($icon['src'], '?'), '/'));
            $this->assertFileExists($path);
            [$width, $height] = getimagesize($path);
            $this->assertSame($icon['sizes'], $width.'x'.$height);
        }
    }

    public function test_service_worker_never_caches_exam_or_auth(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("const CACHE = 'simplify-static-v3';", $sw);
        $this->assertStringContainsString("'/icons/icon-192.png?v=3'", $sw);
        $this->assertStringContainsString("'/icons/logo-splash.png?v=3'", $sw);
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        $this->assertStringContainsString('jee|neet|mock-tests|my-results|login|logout|session', $sw);
        $this->assertStringContainsString("caches.match('/offline.html')", $sw);
        $this->assertFileExists(public_path('offline.html'));

        $pwa = file_get_contents(public_path('pwa.js'));
        $this->assertStringContainsString("navigator.serviceWorker.register('/sw.js')", $pwa);
        $this->assertStringContainsString('beforeinstallprompt', $pwa);
        $this->assertStringContainsString('sc-install-dismissed', $pwa);
    }

    public function test_home_page_advertises_pwa(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('theme-color', false)
            ->assertSee('/pwa.js', false);
    }

    public function test_heartbeat_is_30_seconds(): void
    {
        $console = file_get_contents(resource_path('views/mock-tests/console.blade.php'));
        $this->assertStringContainsString('}, 30000);', $console);
        $this->assertStringNotContainsString('}, 5000);', $console);
    }

    public function test_katex_is_self_hosted_with_cdn_fallback(): void
    {
        $math = file_get_contents(resource_path('views/jee/math.blade.php'));
        $this->assertStringContainsString('/vendor/katex/katex-swap.min.css', $math);
        $this->assertStringContainsString('/vendor/katex/katex.min.js', $math);
        $this->assertStringContainsString('/vendor/katex/contrib/auto-render.min.js', $math);
        $this->assertStringContainsString('onerror', $math);

        foreach (['vendor/katex/katex-swap.min.css', 'vendor/katex/katex.min.js',
                  'vendor/katex/contrib/auto-render.min.js', 'vendor/katex/LICENSE'] as $file) {
            $this->assertFileExists(public_path($file));
        }
        $fonts = glob(public_path('vendor/katex/fonts/*.woff2'));
        $this->assertGreaterThanOrEqual(15, count($fonts));
    }

    public function test_pwa_statics_are_served_through_laravel(): void
    {
        // Production public_html only routes to public/index.php, so these
        // must be served by routes, not the web server.
        $this->get('/manifest.webmanifest')->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json; charset=UTF-8');
        $this->get('/sw.js')->assertOk()
            ->assertHeader('Content-Type', 'text/javascript; charset=UTF-8')
            ->assertHeader('Service-Worker-Allowed', '/')
            ->assertHeader('Cache-Control', 'no-cache, public');
        $this->get('/pwa.js')->assertOk()
            ->assertHeader('Content-Type', 'text/javascript; charset=UTF-8');
        $this->get('/offline.html')->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->get('/icons/icon-192.png')->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->get('/icons/icon-maskable-512.png')->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        // Cache-bust query must still serve the icon file.
        foreach (['icon-192.png', 'icon-512.png', 'icon-maskable-512.png', 'logo-splash.png'] as $icon) {
            $this->get('/icons/'.$icon.'?v=3')->assertOk()
                ->assertHeader('Content-Type', 'image/png');
        }
        $this->get('/vendor/katex/katex-swap.min.css')->assertOk()
            ->assertHeader('Content-Type', 'text/css; charset=UTF-8');
        $this->get('/vendor/katex/katex.min.js')->assertOk()
            ->assertHeader('Content-Type', 'text/javascript; charset=UTF-8');
        $this->get('/vendor/katex/contrib/auto-render.min.js')->assertOk()
            ->assertHeader('Content-Type', 'text/javascript; charset=UTF-8');
        $font = basename(glob(public_path('vendor/katex/fonts/*.woff2'))[0]);
        $this->get('/vendor/katex/fonts/'.$font)->assertOk()
            ->assertHeader('Content-Type', 'font/woff2');
    }

    public function test_assetlinks_verifies_android_twa(): void
    {
        $expected = [[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => 'in.simplifyconnect.twa',
                'sha256_cert_fingerprints' => [
                    'EE:50:12:6C:4A:60:18:82:23:15:E8:7E:2A:D7:1C:A8:BB:88:1A:50:1E:8F:0D:30:28:21:AB:77:26:9D:8D:EA',
                    'B4:93:D6:B6:D9:26:A1:04:88:8B:15:83:86:E9:1A:00:13:5D:C0:69:55:C6:5C:C2:46:55:9C:4A:2B:79:60:FE',
                    '08:D1:E2:73:D5:C1:5C:36:C4:1D:92:FA:E3:00:58:CF:FB:E2:7F:FF:DE:40:6B:87:86:24:8D:4D:0A:0C:A6:EA',
                    '3B:41:CC:6C:91:AF:D3:66:43:27:F3:1D:80:D8:19:D7:B7:F9:52:65:7F:16:BF:F3:10:E2:60:14:90:D1:6B:82',
                ],
            ],
        ]];
        $this->get('/.well-known/assetlinks.json')->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson($expected);
        // Static copy kept in sync for any host that serves public/ directly.
        $this->assertSame($expected,
            json_decode(file_get_contents(public_path('.well-known/assetlinks.json')), true));
    }

    public function test_first_load_splash_markup_on_portal_not_console(): void
    {
        // Clean S-symbol splash logo (supplied stacked logo, text excluded).
        [$w, $h] = getimagesize(public_path('icons/logo-splash.png'));
        $this->assertSame([640, 640], [$w, $h]);
        $this->get('/icons/logo-splash.png?v=3')->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->get('/')->assertOk()
            ->assertSee('id="sc-loading"', false)
            ->assertSee('/icons/logo-splash.png?v=3', false)
            ->assertSee('Simplify Connect')
            ->assertSee('sc-breathe', false)
            ->assertSee('prefers-reduced-motion', false)
            ->assertSee('sc-splash-shown', false);
        // Portal/lobby/login carry the splash via their layouts (file check:
        // /mock-tests itself needs a seeded DB).
        foreach (['mock-tests/index', 'layouts/workspace', 'auth/login'] as $view) {
            $this->assertStringContainsString("@include('layouts.app-loading')",
                file_get_contents(resource_path('views/'.$view.'.blade.php')), $view);
        }
        // Live exam console must never carry the splash.
        $console = file_get_contents(resource_path('views/mock-tests/console.blade.php'));
        $this->assertStringNotContainsString('app-loading', $console);
        $this->assertStringNotContainsString('sc-loading', $console);
    }

    public function test_pwa_static_routes_block_traversal_and_missing(): void
    {
        $this->get('/icons/../manifest.webmanifest')->assertNotFound();
        $this->get('/vendor/katex/../../manifest.webmanifest')->assertNotFound();
        $this->get('/vendor/katex/%2e%2e/%2e%2e/.env')->assertNotFound();
        $this->get('/icons/nope.png')->assertNotFound();
        $this->get('/vendor/katex/nope.js')->assertNotFound();
    }
}
