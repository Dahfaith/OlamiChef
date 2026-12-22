<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Chef;
use App\Models\GalleryItem;
use App\Models\SampleMenu;
use App\Models\Service;
use App\Support\ExperienceCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stage 3: inner public pages. */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = [
        'private-dining' => 'Private dining',
        'luxury-villa-stays' => 'Villa residencies',
        'private-chef-services' => 'Private chef placement',
        'celebrations-and-special-occasions' => 'Celebrations',
        'corporate-and-private-events' => 'Corporate and private events',
        'holiday-culinary-experiences' => 'Holiday culinary experiences',
        'bespoke-catering' => 'Bespoke catering',
        'culinary-teams-for-larger-events' => 'Culinary teams for larger events',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function asProduction(): void
    {
        $this->app['env'] = 'production';
    }

    public function test_all_eight_experiences_keep_their_slugs_and_use_one_name(): void
    {
        $this->assertSame(self::SLUGS, Service::orderBy('display_order')->pluck('title', 'slug')->all());

        $this->asProduction();
        foreach (self::SLUGS as $slug => $title) {
            $this->get(route('experiences.show', $slug))
                ->assertOk()
                ->assertSee('<h1 id="page-title" class="break-words text-display-lg">' . e($title) . '</h1>', false)
                ->assertSee(e(route('book', ['service' => $slug])), false)
                ->assertSee('Related experiences')
                ->assertDontSee('[PLACEHOLDER]');
        }
    }

    public function test_experience_list_links_every_experience_and_keeps_old_anchors(): void
    {
        $response = $this->get('/experiences')->assertOk();
        foreach (array_keys(self::SLUGS) as $slug) {
            // Old links were /experiences#slug: the anchor still exists.
            $response->assertSee('id="' . $slug . '"', false)
                ->assertSee(route('experiences.show', $slug));
        }
    }

    public function test_unknown_or_unpublished_experience_is_a_404(): void
    {
        $this->get('/experiences/not-a-thing')->assertNotFound()->assertSee('Page not found');

        Service::where('slug', 'bespoke-catering')->update(['is_published' => false]);
        $this->get('/experiences/bespoke-catering')->assertNotFound();
        $this->get('/experiences')->assertDontSee(route('experiences.show', 'bespoke-catering'));
    }

    public function test_who_it_suits_is_draft_until_approved(): void
    {
        $text = ExperienceCopy::SUITS['private-dining'];

        $this->get('/experiences/private-dining')->assertSee($text)->assertSee('Draft');

        $this->asProduction();
        $this->get('/experiences/private-dining')->assertDontSee($text)->assertDontSee('Who it suits');

        Service::where('slug', 'private-dining')->update(['suits_approved' => true]);
        $this->get('/experiences/private-dining')->assertSee($text)->assertSee('Who it suits');
    }

    public function test_homepage_panels_link_to_experience_pages(): void
    {
        $this->asProduction();
        $this->get('/')
            ->assertSee(route('experiences.show', 'luxury-villa-stays'))
            ->assertSee('Villa residencies')
            ->assertSee('Celebrations');
    }

    public function test_empty_sections_are_hidden_from_nav_and_sitemap_but_still_help_visitors(): void
    {
        $this->asProduction();

        $home = $this->get('/');
        foreach (['chefs.index', 'menus.index', 'gallery'] as $name) {
            $home->assertDontSee('href="' . route($name) . '"', false);
        }

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString(route('chefs.index'), $sitemap);
        $this->assertStringNotContainsString(route('menus.index'), $sitemap);
        $this->assertStringNotContainsString(route('gallery'), $sitemap);
        $this->assertStringNotContainsString(route('privacy'), $sitemap);
        $this->assertStringContainsString(route('experiences.show', 'private-dining'), $sitemap);

        foreach (['/chefs' => 'Chef profiles are on their way', '/sample-menus' => 'Sample menus are on their way', '/gallery' => 'Photos from our evenings are on their way'] as $url => $title) {
            $this->get($url)
                ->assertOk()
                ->assertSee($title)
                ->assertSee('<meta name="robots" content="noindex">', false)
                ->assertSee('href="' . route('book') . '"', false)
                ->assertDontSee('[PLACEHOLDER]');
        }
    }

    public function test_published_content_brings_the_sections_back(): void
    {
        $chef = Chef::create(['slug' => 'test-chef', 'name' => 'Test Chef', 'title' => 'Chef', 'bio' => 'Bio.', 'is_published' => true, 'cuisine_expertise' => ['Seafood', 'French']]);
        SampleMenu::create(['slug' => 'm1', 'title' => 'Approved menu', 'status' => 'approved', 'courses' => [['course' => 'Main', 'dish' => 'A dish']]]);
        SampleMenu::create(['slug' => 'm2', 'title' => 'Draft menu', 'status' => 'draft', 'courses' => []]);
        GalleryItem::create(['title' => 'Table', 'category' => 'food_photography', 'image_url' => '/storage/x.jpg', 'alt_text' => 'A table', 'is_published' => true]);

        $this->asProduction();
        $this->get('/')->assertSee('href="' . route('chefs.index') . '"', false)
            ->assertSee('href="' . route('menus.index') . '"', false)
            ->assertSee('href="' . route('gallery') . '"', false);
        $this->get('/sample-menus')->assertSee('Approved menu')->assertDontSee('Draft menu')
            ->assertDontSee('<meta name="robots" content="noindex">', false);
        $this->get('/chefs/test-chef')->assertOk()->assertSee('Test Chef')
            ->assertSee(e(route('book', ['chef' => $chef->id])), false);

        // Old filter URLs still work.
        $this->get('/chefs?cuisine=Seafood')->assertOk()->assertSee('Test Chef');
        $this->get('/chefs?cuisine=Thai')->assertOk()->assertSee('No chefs for this cuisine yet');
        $this->get('/gallery?category=food_photography')->assertOk()->assertSee('A table');
    }

    public function test_no_page_uses_the_old_chef_photo(): void
    {
        Chef::create(['slug' => 'no-photo', 'name' => 'No Photo', 'title' => 'Chef', 'bio' => 'Bio.', 'is_published' => true]);
        foreach (['/', '/experiences', '/experiences/private-dining', '/chefs', '/chefs/no-photo', '/about', '/book'] as $url) {
            $this->get($url)->assertDontSee('hero-chef.jpg');
        }
        $this->assertFileDoesNotExist(public_path('images/hero-chef.jpg'));
    }

    public function test_booking_keeps_its_query_preselection(): void
    {
        $chef = Chef::create(['slug' => 'pick', 'name' => 'Pick Me', 'title' => 'Chef', 'bio' => 'Bio.', 'is_published' => true]);

        $html = $this->get('/book?service=bespoke-catering&chef=' . $chef->id)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="bespoke-catering"\s+class="[^"]*"\s+checked/', $html);
        $this->assertStringContainsString('<option value="' . $chef->id . '" selected>', $html);
    }

    public function test_booking_confirmation_gives_reference_and_never_mentions_email(): void
    {
        // An older single-page form posting everything at once still works.
        $this->post('/book', [
            'full_name' => 'Ada Guest',
            'email' => 'ada@example.com',
            'phone_country_code' => '+27',
            'phone_number' => '821234567',
            'service_slug' => 'private-dining',
            'preferred_date' => now('Africa/Johannesburg')->addDays(10)->format('Y-m-d'),
            'preferred_time' => '19:30',
            'event_location' => 'Constantia',
            'guest_count' => 6,
            'privacy_consent' => '1',
            'has_allergies' => 'no',
        ])->assertRedirect(route('book.received'));

        $booking = Booking::firstOrFail();
        $page = $this->get('/book/received')->assertOk()
            ->assertSee($booking->reference_number)
            ->assertSee('href="' . route('track') . '"', false)
            ->assertSee(now('Africa/Johannesburg')->addDays(10)->format('d/m/Y'))
            ->assertSee('19:30')
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/check your (e-?mail|inbox)|email has been sent|sent to your email/i', $page);
    }

    public function test_track_finds_a_booking_and_shows_the_event_date_unshifted(): void
    {
        Booking::create([
            'reference_number' => 'OCC-2026-1111AA', 'full_name' => 'A', 'email' => 'a@example.com',
            'phone_country_code' => '+27', 'phone_number' => '820000000', 'service_name' => 'Private dining',
            'preferred_date' => '2027-01-01', 'preferred_time' => '23:30', 'event_location' => 'X',
            'guest_count' => 4, 'cuisine_preferences' => '', 'dietary_requirements' => '', 'special_requests' => '',
            'additional_info' => '', 'status' => 'pending',
        ]);

        $this->post('/track', ['reference_number' => 'occ-2026-1111aa', 'email' => 'A@example.com'])
            ->assertOk()->assertSee('Private dining')->assertSee('01/01/2027')->assertSee('23:30');
        $this->post('/track', ['reference_number' => 'OCC-0', 'email' => 'a@example.com'])->assertSee('We couldn’t find that enquiry', false);
    }

    public function test_contact_form_still_saves_messages(): void
    {
        $this->post('/contact', [
            'full_name' => 'Sam', 'email' => 'sam@example.com', 'subject' => 'General Concierge Enquiry',
            'message' => 'Hello there, a question.',
        ])->assertRedirect();
        $this->assertDatabaseHas('contact_enquiries', ['email' => 'sam@example.com']);
        $this->get('/contact')->assertSee('Thank you');
    }

    public function test_privacy_notice_is_draft_only_until_approved(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('Draft for legal review');
        $this->get('/contact')->assertSee(route('privacy'));

        $this->asProduction();
        $this->get('/privacy')->assertNotFound();
        $this->get('/contact')->assertDontSee(route('privacy'));
        $this->get('/book')->assertDontSee(route('privacy'));

        config(['olami.privacy_approved' => true]);
        $this->get('/privacy')->assertOk()->assertDontSee('Draft for legal review');
        $this->assertStringContainsString(route('privacy'), $this->get('/sitemap.xml')->getContent());
    }

    public function test_footer_no_longer_has_a_plan_an_evening_button(): void
    {
        $this->asProduction();
        $footer = str($this->get('/about')->getContent())->after('<footer')->before('</footer>');
        $this->assertStringNotContainsString('Plan an evening', (string) $footer);
    }
}
