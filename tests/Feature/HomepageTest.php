<?php

namespace Tests\Feature;

use App\Models\Chef;
use App\Models\Dish;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Homepage in its two states: local (drafts and placeholders shown) and
 * production (only approved content; empty sections and links left out).
 */
class HomepageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // The eight experiences come from the seeder, as in production.
        // Seeded per test (inside its transaction): the schema may already
        // have been migrated by another test class without seeding.
        $this->seed();
    }

    private const DRAFT_MARKERS = ['[PLACEHOLDER]', 'data-placeholder', 'Draft – confirm', '>Draft<', 'Region to confirm'];

    private function asProduction(): void
    {
        $this->app['env'] = 'production';
    }

    public function test_local_shows_drafts_and_placeholders(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Durban samoosas', $html);
        $this->assertStringContainsString('>Draft<', $html);
        $this->assertStringContainsString('[PLACEHOLDER]', $html);
        $this->assertStringContainsString('id="dishes-title"', $html);
        $this->assertStringContainsString('id="story-title"', $html);
        $this->assertStringContainsString('id="gallery-title"', $html);
        $this->assertStringContainsString('id="faq-title"', $html);
        $this->assertStringContainsString('Can you cook for allergies and dietary needs?', $html);
    }

    public function test_production_shows_no_draft_or_placeholder_content(): void
    {
        $this->asProduction();
        $html = $this->get('/')->assertOk()->getContent();

        foreach (self::DRAFT_MARKERS as $marker) {
            $this->assertStringNotContainsString($marker, $html, "Found {$marker} in production homepage");
        }
        foreach (Dish::pluck('name') as $name) {
            $this->assertStringNotContainsString(e($name), $html);
        }
        // Sections with nothing approved are left out entirely.
        foreach (['dishes-title', 'story-title', 'gallery-title', 'faq-title'] as $id) {
            $this->assertStringNotContainsString("id=\"{$id}\"", $html);
        }
        $this->assertStringNotContainsString('data-marquee', $html);
    }

    public function test_production_shows_the_approved_copy(): void
    {
        $this->asProduction();
        $this->get('/')
            ->assertOk()
            ->assertSee('Exceptional chefs. Extraordinary experiences.')
            ->assertSee('Private dining, villa residencies and trusted culinary staff for hosts across South Africa.')
            ->assertSee('A tasting menu cooked and served in your own home, from two guests to a full table.')
            ->assertSee('Milestone dinners, anniversaries and intimate gatherings, planned around your guests.')
            ->assertSee('A chef in residence for your stay, from slow breakfasts to late dinners outside.')
            ->assertSee('Vetted, discreet chefs for households that need regular help.')
            ->assertSee('We talk.')
            ->assertSee('We plan.')
            ->assertSee('You host.')
            ->assertSee('What are we celebrating?')
            ->assertSee('View all experiences');
    }

    public function test_live_preview_matches_production_locally(): void
    {
        $html = $this->get('/?as=live')->assertOk()->getContent();

        foreach (self::DRAFT_MARKERS as $marker) {
            $this->assertStringNotContainsString($marker, $html);
        }
    }

    public function test_drafts_cannot_be_switched_on_in_production(): void
    {
        $this->asProduction();
        config(['olami.show_drafts' => true]);

        $this->get('/')->assertOk()->assertDontSee('[PLACEHOLDER]')->assertDontSee('Durban samoosas');
    }

    public function test_menu_hides_empty_chefs_and_gallery_in_production(): void
    {
        $this->asProduction();
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('href="' . route('chefs.index') . '"', $html);
        $this->assertStringNotContainsString('href="' . route('gallery') . '"', $html);
        $this->assertStringContainsString('href="' . route('experiences') . '"', $html);
    }

    public function test_approved_content_appears_in_production(): void
    {
        $this->asProduction();
        Dish::where('slug', 'durban-samoosas')->update(['status' => 'approved']);
        Faq::where('topic', 'travel')->update(['status' => 'approved', 'answer' => 'Real answer from the owner.']);
        Faq::where('topic', 'notice')->update(['status' => 'approved']); // no answer yet: stays hidden
        Chef::create(['slug' => 'test-chef', 'name' => 'Test Chef', 'bio' => 'Bio', 'is_published' => true]);
        GalleryItem::create(['title' => 'Table', 'category' => 'events_and_celebrations', 'image_url' => '/storage/gallery/t.jpg', 'alt_text' => 'A dinner table', 'is_published' => true]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Durban samoosas', $html);
        $this->assertStringNotContainsString('Braai-glazed ribs', $html);
        $this->assertStringContainsString('data-marquee', $html);
        $this->assertStringContainsString('Real answer from the owner.', $html);
        $this->assertStringNotContainsString('How far ahead should I book?', $html);
        $this->assertStringContainsString('Meet the chefs', $html);
        $this->assertStringContainsString('Test Chef', $html);
        $this->assertStringContainsString('A dinner table', $html);
        $this->assertStringContainsString('href="' . route('chefs.index') . '"', $html);
        $this->assertStringContainsString('href="' . route('gallery') . '"', $html);
        foreach (self::DRAFT_MARKERS as $marker) {
            $this->assertStringNotContainsString($marker, $html);
        }
    }

    public function test_dishes_with_photos_come_first(): void
    {
        $names = Dish::forHomepage()->pluck('name')->all();

        $this->assertSame(['Durban samoosas', 'Braai-glazed ribs'], array_slice($names, 0, 2));
        $this->assertCount(6, $names);
    }

    public function test_prawn_photo_is_hero_only_and_not_named(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertSame(1, preg_match_all('/<img[^>]+prawn-curry/', $html), 'prawn photo used once (hero)');
        $this->assertStringNotContainsString('Durban-style prawn curry', strstr(strstr($html, 'data-hero'), '</section>', true));
        $this->assertNull(Dish::where('slug', 'durban-style-prawn-curry')->value('photo_key'));
    }

    public function test_enquiry_links_carry_the_experience(): void
    {
        $this->get('/')
            ->assertSee(route('book', ['service' => 'private-dining']), false)
            ->assertSee(route('book', ['service' => 'luxury-villa-stays']), false);
    }

    public function test_panels_follow_service_publishing(): void
    {
        \App\Models\Service::where('slug', 'luxury-villa-stays')->update(['is_published' => false]);
        $this->asProduction();

        $this->get('/')->assertDontSee('Villa residencies')->assertSee('Private dining');
    }

    public function test_migration_keeps_the_old_homepage_setting(): void
    {
        $this->assertTrue(SiteSetting::where('key', 'homepage')->exists());
        $this->assertSame('', SiteSetting::getValue('homepage')['story_body']);
    }

    public function test_whatsapp_is_the_round_icon_only(): void
    {
        SiteSetting::updateOrCreate(['key' => 'contact_info'], ['value' => ['whatsapp_number' => '+27 82 000 0000']]);

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('data-whatsapp', $html);
        $this->assertStringNotContainsString('data-compact', $html);
        $this->assertStringNotContainsString('data-whatsapp-label', $html);
        $this->assertStringContainsString('<span class="sr-only">WhatsApp us (opens in a new tab)</span>', $html);
    }

    public function test_structured_data_has_no_invented_details(): void
    {
        $this->asProduction();
        $html = $this->get('/')->getContent();
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $m);
        $data = json_decode($m[1], true);

        $this->assertSame('LocalBusiness', $data['@type']);
        $this->assertArrayNotHasKey('aggregateRating', $data);
        $this->assertArrayNotHasKey('address', $data);
        $this->assertArrayNotHasKey('priceRange', $data);
    }
}
