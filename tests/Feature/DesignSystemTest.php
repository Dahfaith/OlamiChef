<?php

namespace Tests\Feature;

use App\Support\Format;
use App\Support\Photos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_styleguide_is_not_available_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/styleguide')->assertNotFound();
    }

    public function test_styleguide_renders_locally(): void
    {
        $this->app['env'] = 'local';

        $this->get('/styleguide')
            ->assertOk()
            ->assertSee('Exceptional chefs. Extraordinary experiences.');
    }

    public function test_placeholder_never_shows_its_label_in_production(): void
    {
        $this->app['env'] = 'production';
        $html = Blade::render('<x-ui.placeholder label="Chef portrait" />');

        $this->assertStringNotContainsString('[PLACEHOLDER]', $html);
        $this->assertStringNotContainsString('Placeholder:', $html);
        // Still detectable by the pre-launch check.
        $this->assertStringContainsString('data-placeholder="Chef portrait"', $html);
    }

    public function test_placeholder_shows_its_label_locally(): void
    {
        $this->app['env'] = 'local';

        $this->assertStringContainsString(
            '[PLACEHOLDER] Chef portrait',
            Blade::render('<x-ui.placeholder label="Chef portrait" />')
        );
    }

    public function test_a_photo_cannot_appear_twice_on_one_page(): void
    {
        $html = Blade::render(
            '<x-ui.arch-image photo="prawn-curry-cutout" shape="none" ratio="natural" eager />'
            . '<x-ui.arch-image photo="prawn-curry-rice" />'
        );

        // The cut-out is made from the same original, so the second use falls back.
        $this->assertSame(1, substr_count($html, '<picture'));
        $this->assertStringContainsString('data-placeholder="Photo already used on this page: prawn-curry-rice"', $html);
    }

    public function test_library_photos_are_lazy_unless_eager_and_capped_at_original_size(): void
    {
        $lazy = Blade::render('<x-ui.arch-image photo="samosas-green-chilli" />');
        app()->forgetScopedInstances();
        $eager = Blade::render('<x-ui.arch-image photo="samosas-green-chilli" eager />');

        $this->assertStringContainsString('loading="lazy"', $lazy);
        $this->assertStringContainsString('max-width: 900px; max-height: 600px', $lazy);
        $this->assertStringContainsString('type="image/webp"', $lazy);
        $this->assertStringNotContainsString('loading="lazy"', $eager);
        $this->assertStringContainsString('fetchpriority="high"', $eager);
    }

    public function test_every_library_photo_has_alt_text_and_built_files(): void
    {
        $photos = new Photos();

        foreach (array_keys(config('photos')) as $name) {
            $photo = $photos->get($name);
            $this->assertNotNull($photo, "{$name} is missing from the image manifest");
            $this->assertNotSame('', trim($photo['alt']), "{$name} has no alt text");
            $this->assertFileExists(public_path(config("photos.{$name}.file")));
        }
    }

    public function test_south_african_formats(): void
    {
        $this->assertSame("R12\u{00A0}500", Format::rand(12500));
        $this->assertSame("R1\u{00A0}250,50", Format::rand(1250.5, cents: true));
        $this->assertSame('23/12/2026', Format::date('2026-12-23'));
        // A UTC timestamp is shown in Johannesburg time (UTC+2).
        $this->assertSame('23/12/2026 18:30', Format::dateTime(\Illuminate\Support\Carbon::parse('2026-12-23 16:30:00', 'UTC')));
    }
}
