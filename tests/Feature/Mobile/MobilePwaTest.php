<?php

namespace Tests\Feature\Mobile;

class MobilePwaTest extends MobileTestCase
{
    public function test_offline_page_is_public(): void
    {
        $this->get(route('mobile.offline'))
            ->assertOk()
            ->assertSee('data-view="mobile"', false);
    }

    public function test_manifest_is_valid_and_lists_required_icons(): void
    {
        $path = public_path('manifest.webmanifest');

        $this->assertFileExists($path);

        $manifest = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('GABUT', $manifest['name']);
        $this->assertSame('GABUT', $manifest['short_name']);
        $this->assertSame('/dashboard', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#05070a', $manifest['theme_color']);

        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);

        $purposes = array_column($manifest['icons'], 'purpose');
        $this->assertContains('maskable', $purposes);
    }

    public function test_icon_files_exist_and_are_png(): void
    {
        $icons = [
            'icon-192.png' => [192, 192],
            'icon-512.png' => [512, 512],
            'icon-maskable-192.png' => [192, 192],
            'icon-maskable-512.png' => [512, 512],
        ];

        foreach ($icons as $file => [$width, $height]) {
            $path = public_path('icons/'.$file);

            $this->assertFileExists($path);

            $info = getimagesize($path);

            $this->assertNotFalse($info);
            $this->assertSame(IMAGETYPE_PNG, $info[2]);
            $this->assertSame($width, $info[0]);
            $this->assertSame($height, $info[1]);
        }
    }

    public function test_service_worker_never_caches_navigation_requests(): void
    {
        $source = (string) file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("request.mode === 'navigate'", $source);
        $this->assertStringContainsString('caches.match(OFFLINE_URL)', $source);
        $this->assertStringContainsString("const OFFLINE_URL = '/offline'", $source);

        $navigateStart = (int) strpos($source, "request.mode === 'navigate'");
        $navigateBlock = substr($source, $navigateStart);
        $navigateBlock = substr($navigateBlock, 0, (int) strpos($navigateBlock, 'return;'));

        $this->assertStringContainsString('fetch(event.request)', $navigateBlock);
        $this->assertStringNotContainsString('cache.put', $navigateBlock);
    }

    public function test_mobile_layout_links_manifest_and_install_button(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->get('/')
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('data-install-app', false);
    }

    public function test_desktop_layout_does_not_link_manifest(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('manifest.webmanifest', false);
    }
}
