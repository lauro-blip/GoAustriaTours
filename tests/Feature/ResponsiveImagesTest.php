<?php

namespace Tests\Feature;

use App\Support\Img;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bundled photos are offered in every size that exists, so phones download the small ones. */
class ResponsiveImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_srcset_lists_the_existing_sizes_up_to_the_given_file(): void
    {
        $set = Img::srcset(asset('images/winter/hallstatt-768.webp'));
        $this->assertStringContainsString('hallstatt-480.webp 480w', $set);
        $this->assertStringContainsString('hallstatt-768.webp 768w', $set);
        $this->assertStringNotContainsString('1280w', $set);   // never wider than the file the slot used before

        $this->assertSame('', Img::srcset(asset('storage/uploads/x.webp')));
        $this->assertSame('', Img::srcset(asset('images/winter/does-not-exist.webp')));
    }

    public function test_every_photo_family_has_a_480_version(): void
    {
        foreach (['winter', 'packages', 'journal', 'gallery'] as $dir) {
            foreach (glob(public_path("images/{$dir}/*.webp")) as $f) {
                $name = basename($f, '.webp');
                if (preg_match('/-(240|480|768|1280|1600|thumb)$/', $name) || preg_match('/^(hero|tour)-/', $name) || getimagesize($f)[0] <= 520) {
                    continue;
                }
                $this->assertFileExists(public_path("images/{$dir}/{$name}-480.webp"), "{$dir}/{$name} needs a -480 version");
            }
        }
    }

    public function test_home_page_uses_the_small_logo_and_480_photos(): void
    {
        $this->seed();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('logo-white-340.webp 340w', $html);
        $this->assertStringContainsString('-480.webp 480w', $html);
    }
}
