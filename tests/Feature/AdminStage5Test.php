<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AdminUser;
use App\Models\Booking;
use App\Models\BookingNote;
use App\Models\Chef;
use App\Models\Dish;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\SampleMenu;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\AdminPassword;
use App\Support\Csv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Stage 5: admin, and the fixes that came with it. */
class AdminStage5Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        RateLimiter::clear('x');
    }

    private function admin(): User
    {
        return User::firstOrFail();
    }

    private function asProduction(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function booking(array $overrides = []): Booking
    {
        static $n = 0;
        $n++;

        return Booking::create(array_merge([
            'reference_number' => sprintf('OCC-2026-%04dAA', $n), 'full_name' => 'Thandi Guest', 'email' => "guest{$n}@example.com",
            'phone_country_code' => '+27', 'phone_number' => '082 123 4567', 'service_name' => 'Private dining',
            'service_id' => Service::where('slug', 'private-dining')->value('id'),
            'preferred_date' => '2027-03-01', 'preferred_time' => '19:00', 'event_location' => '1 Test Road, Durban',
            'guest_count' => 6, 'cuisine_preferences' => '', 'dietary_requirements' => 'Halal', 'special_requests' => '',
            'additional_info' => '', 'status' => 'new',
        ], $overrides));
    }

    private function step(int $step, array $answers, array $extra = [])
    {
        return $this->post('/book/step', array_merge(['step' => $step, 'action' => 'next'], $answers, $extra));
    }

    private function toStep3(string $service = 'private-dining'): void
    {
        $two = match ($service) {
            'luxury-villa-stays' => ['preferred_date' => now('Africa/Johannesburg')->addDays(5)->format('Y-m-d'), 'end_date' => now('Africa/Johannesburg')->addDays(9)->format('Y-m-d'), 'event_location' => 'Camps Bay'],
            'private-chef-services' => ['preferred_date' => now('Africa/Johannesburg')->addDays(5)->format('Y-m-d'), 'event_location' => 'Sandton'],
            default => ['preferred_date' => now('Africa/Johannesburg')->addDays(5)->format('Y-m-d'), 'preferred_time' => '19:00', 'event_location' => 'Durban'],
        };
        $this->step(1, ['service_slug' => $service]);
        $this->step(2, $two);
    }

    // --- Part 1 fixes ---------------------------------------------------------

    public function test_the_allergy_question_is_required_and_yes_needs_details(): void
    {
        $this->toStep3();
        $this->get('/book?step=3')->assertSee('Does anyone have an allergy?')->assertSee('name="has_allergies"', false);

        $this->step(3, ['guest_count' => '4'])->assertSessionHasErrors(['has_allergies' => 'Choose No or Yes.']);
        $this->step(3, ['guest_count' => '4', 'has_allergies' => 'yes'])->assertSessionHasErrors(['allergies' => 'List each allergy and how severe it is.']);
        $this->step(3, ['guest_count' => '4', 'has_allergies' => 'yes', 'allergies' => 'Peanuts (severe)'])->assertSessionHasNoErrors();
        // "No" drops any details typed earlier.
        $this->step(3, ['guest_count' => '4', 'has_allergies' => 'no', 'allergies' => 'Peanuts (severe)'])->assertSessionHasNoErrors();
        $this->step(4, ['full_name' => 'Ada Guest', 'email' => 'ada@example.com', 'phone_country_code' => '+27', 'phone_number' => '82 123 4567', 'privacy_consent' => '1']);
        $this->get('/book?step=5');
        $this->post('/book', ['token' => $this->draftToken()])->assertRedirect(route('book.received'));

        $b = Booking::sole();
        $this->assertSame('no', $b->has_allergies);
        $this->assertNull($b->allergies);
        $this->actingAs($this->admin())->get(route('admin.bookings.show', $b))->assertSee('Guest said none.');
    }

    private function draftToken(): string
    {
        $raw = session(\App\Support\BookingForm::SESSION);

        return json_decode(\Illuminate\Support\Facades\Crypt::decryptString($raw['data']), true)['token'];
    }

    public function test_admin_shows_details_none_or_not_asked(): void
    {
        $this->actingAs($this->admin());
        $yes = $this->booking(['has_allergies' => 'yes', 'allergies' => 'Shellfish (anaphylaxis)']);
        $old = $this->booking(['has_allergies' => null, 'allergies' => null]);

        $html = $this->get(route('admin.bookings.show', $yes))->assertOk()->getContent();
        $this->assertStringContainsString('Shellfish (anaphylaxis)', str($html)->after('id="allergy-title"')->before('</div>')->value());
        $this->get(route('admin.bookings.show', $old))->assertSee('Not asked.');
    }

    public function test_titles_follow_the_kind_of_booking(): void
    {
        $this->get('/book?service=luxury-villa-stays')->assertSee('Plan your stay');
        $this->step(1, ['service_slug' => 'private-chef-services']);
        $this->get('/book?step=2')->assertSee('Request a private chef')->assertDontSee('Plan an evening</h1>', false);
        $this->toStep3('private-chef-services');
        $this->get('/book?step=3')->assertSee('Household and food');

        // A holiday of several days is a stay; one event is an evening.
        $this->step(1, ['service_slug' => 'holiday-culinary-experiences']);
        $this->step(2, ['holiday_length' => 'several']);
        $this->get('/book?step=2')->assertSee('Plan your stay');
        $this->step(2, ['holiday_length' => 'one']);
        $this->get('/book?step=2')->assertSee('Plan an evening');
    }

    public function test_consent_says_plan_your_booking_and_hides_the_privacy_notice_until_approved(): void
    {
        $this->toStep3();
        $this->step(3, ['guest_count' => '4', 'has_allergies' => 'no']);
        $this->get('/book?step=4')->assertSee('plan your booking')->assertDontSee('plan the event');

        $this->asProduction();
        $html = $this->get('/book?step=4')->assertOk()->getContent();
        $this->assertStringContainsString('plan your booking.', $html);
        $this->assertStringNotContainsStringIgnoringCase('privacy notice', $html);
        $this->assertStringNotContainsString(route('privacy'), $html);
        $this->get('/privacy')->assertNotFound();
    }

    public function test_who_it_suits_three_is_reworded_and_all_eight_stay_hidden(): void
    {
        $this->assertSame('Households that need a private chef for a short time or on an ongoing basis.',
            Service::where('slug', 'private-chef-services')->value('suits'));
        $this->assertSame(0, Service::where('suits_approved', true)->count());
        $this->assertSame(8, Service::whereNotNull('suits')->count());

        $this->asProduction();
        $this->get(route('experiences.show', 'private-chef-services'))->assertOk()->assertDontSee('Households that need a private chef');
    }

    public function test_the_suits_migration_changes_only_unedited_text(): void
    {
        $migration = require database_path('migrations/2026_12_22_000005_stage5_admin.php');
        $old = 'Households that need a chef for a short time or on an ongoing basis, including those following a set diet.';
        Service::where('slug', 'private-chef-services')->update(['suits' => $old, 'suits_approved' => true]);
        $migration->rewordSuits();
        $this->assertSame('Households that need a private chef for a short time or on an ongoing basis.', Service::where('slug', 'private-chef-services')->value('suits'));
        $this->assertFalse((bool) Service::where('slug', 'private-chef-services')->value('suits_approved'), 'new wording needs approving');

        Service::where('slug', 'private-chef-services')->update(['suits' => 'Owner edited this.']);
        $migration->rewordSuits();
        $this->assertSame('Owner edited this.', Service::where('slug', 'private-chef-services')->value('suits'));
    }

    // --- Statuses ---------------------------------------------------------------

    public function test_old_statuses_are_mapped_with_a_note_and_no_email(): void
    {
        Mail::fake();
        $migration = require database_path('migrations/2026_12_22_000006_booking_statuses.php');
        $migration->down(); // nothing to undo yet: no system notes
        $rows = [];
        foreach (['pending' => 'new', 'under_review' => 'new', 'approved' => 'confirmed', 'declined' => 'cancelled', 'completed' => 'completed', 'cancelled' => 'cancelled'] as $old => $new) {
            $rows[$old] = [$this->booking(['status' => $old]), $new];
        }

        $migration->up();

        foreach ($rows as $old => [$booking, $new]) {
            $this->assertSame($new, $booking->fresh()->status, "{$old} becomes {$new}");
        }
        $notes = BookingNote::where('author_email', 'system (status update)')->get();
        $this->assertCount(4, $notes, 'one note for each booking whose status changed');
        $this->assertStringContainsString('Under Review', $notes->firstWhere('booking_id', $rows['under_review'][0]->id)->note);
        $this->assertStringContainsString('No email was sent', $notes->first()->note);
        Mail::assertNothingSent();
        Mail::assertNothingQueued();

        // Running it again changes nothing.
        $migration->up();
        $this->assertSame(4, BookingNote::where('author_email', 'system (status update)')->count());

        // Rolling back restores the old statuses and removes the notes.
        $migration->down();
        foreach ($rows as $old => [$booking]) {
            $this->assertSame($old, $booking->fresh()->status);
        }
        $this->assertSame(0, BookingNote::where('author_email', 'system (status update)')->count());
    }

    public function test_rollback_gives_every_booking_a_status_the_older_site_knows(): void
    {
        Mail::fake();
        $migration = require database_path('migrations/2026_12_22_000006_booking_statuses.php');
        $old = ['pending', 'under_review', 'approved', 'declined', 'completed', 'cancelled'];
        $before = $this->booking(['status' => 'under_review']);
        $migration->up();

        // After the deploy: new bookings and hand-made changes.
        $made = [];
        foreach (['new', 'contacted', 'quoted', 'confirmed', 'completed', 'cancelled'] as $s) {
            $made[$s] = $this->booking(['status' => $s]);
        }
        $count = Booking::count();

        $migration->down();
        $this->assertSame($count, Booking::count(), 'no booking lost');
        $this->assertSame([], Booking::whereNotIn('status', $old)->pluck('status')->all(), 'only old statuses left');
        $this->assertSame('under_review', $before->fresh()->status, 'untouched booking gets its exact old status');
        $this->assertSame('pending', $made['new']->fresh()->status);
        $this->assertSame('under_review', $made['contacted']->fresh()->status);
        $this->assertSame('under_review', $made['quoted']->fresh()->status);
        $this->assertSame('approved', $made['confirmed']->fresh()->status);
        $this->assertSame(4, BookingNote::where('author_email', 'system (status rollback)')->count());
        $this->assertStringContainsString('"Quoted"', BookingNote::where('booking_id', $made['quoted']->id)->value('note'));

        // On the older site someone changes one booking, and a new one arrives.
        $made['quoted']->update(['status' => 'approved']);
        $late = $this->booking(['status' => 'pending']);

        // Roll forward again.
        $migration->up();
        $this->assertSame('new', $made['new']->fresh()->status);
        $this->assertSame('contacted', $made['contacted']->fresh()->status);
        $this->assertSame('confirmed', $made['quoted']->fresh()->status, 'changed on the older site: mapped, not restored');
        $this->assertSame('new', $late->fresh()->status);
        $this->assertSame('new', $before->fresh()->status);
        $this->assertSame(0, BookingNote::where('author_email', 'system (status rollback)')->count());
        $this->assertSame($count + 1, Booking::count());
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_track_shows_friendly_status_words(): void
    {
        $this->booking(['reference_number' => 'OCC-2026-9001ZZ', 'email' => 't@example.com', 'status' => 'new']);
        $this->post('/track', ['reference_number' => 'OCC-2026-9001ZZ', 'email' => 't@example.com'])->assertSee('Received')->assertDontSee('>New<', false);
        Booking::where('reference_number', 'OCC-2026-9001ZZ')->update(['status' => 'contacted']);
        $this->post('/track', ['reference_number' => 'OCC-2026-9001ZZ', 'email' => 't@example.com'])->assertSee('In discussion');
    }

    // --- Bookings in admin ------------------------------------------------------

    public function test_booking_page_has_save_only_while_email_is_off_and_tap_to_contact(): void
    {
        config(['mail.default' => 'array']); // MAIL_MAILER=array: no provider
        $b = $this->booking();
        $html = $this->actingAs($this->admin())->get(route('admin.bookings.show', $b))->assertOk()->getContent();

        $this->assertStringNotContainsString('Notify', $html);
        $this->assertMatchesRegularExpression('/<span data-label>Save<\/span>/', $html);
        $this->assertStringContainsString('href="tel:+27821234567"', $html);
        $this->assertStringContainsString('href="https://wa.me/27821234567?text=', $html);
        $this->assertStringContainsString('href="mailto:' . $b->email, $html);
    }

    public function test_status_chef_and_note_are_saved_without_emailing_the_guest(): void
    {
        Mail::fake();
        $chef = Chef::create(['slug' => 'c', 'name' => 'Chef Naledi', 'title' => 'Chef', 'bio' => 'Bio', 'is_published' => true]);
        $b = $this->booking();

        $this->actingAs($this->admin())->patch(route('admin.bookings.update', $b), [
            'status' => 'contacted', 'assigned_chef_id' => $chef->id, 'note' => 'Called, will send menu.', 'notify' => '1',
        ])->assertRedirect()->assertSessionHas('success', 'Saved.');

        $b->refresh();
        $this->assertSame('contacted', $b->status);
        $this->assertSame($chef->id, $b->assigned_chef_id);
        $this->assertSame('Called, will send menu.', $b->notes()->first()->note);
        Mail::assertNothingSent();
        $this->assertTrue(AdminAuditLog::where('action', 'booking.update')->exists());

        $this->patch(route('admin.bookings.update', $b), ['status' => 'approved'])->assertSessionHasErrors('status');
    }

    public function test_list_shows_new_count_and_searches_and_filters(): void
    {
        $chef = Chef::create(['slug' => 'c', 'name' => 'Chef Naledi', 'title' => 'Chef', 'bio' => 'Bio', 'is_published' => true]);
        $this->booking(['full_name' => 'Zola Mkhize']);
        $this->booking(['full_name' => 'Pieter Smit', 'status' => 'confirmed', 'assigned_chef_id' => $chef->id, 'phone_number' => '083 555 1212']);
        $this->actingAs($this->admin());

        $this->get(route('admin.bookings.index'))->assertOk()->assertSee('1 new');
        $this->search('zola')->assertSee('Zola Mkhize')->assertDontSee('Pieter Smit');
        $this->search('0835551212')->assertSee('Pieter Smit')->assertDontSee('Zola Mkhize');
        $this->search('');
        $this->get(route('admin.bookings.index', ['status' => 'confirmed']))->assertSee('Pieter Smit')->assertDontSee('Zola Mkhize');
        $this->get(route('admin.bookings.index', ['chef' => 'none']))->assertSee('Zola Mkhize')->assertDontSee('Pieter Smit');
        $this->search("%' OR 1=1 --")->assertOk()->assertDontSee('Zola Mkhize');
        // Search and a choice filter together.
        $this->search('smit', ['status' => 'new'])->assertDontSee('Pieter Smit');
        $this->search('smit', ['status' => 'confirmed'])->assertSee('Pieter Smit');
    }

    /** Search the way the form does (POST), then open the list it redirects to. */
    private function search(string $q, array $filters = [])
    {
        $response = $this->post(route('admin.bookings.search'), ['q' => $q] + $filters);
        $response->assertRedirect(route('admin.bookings.index', array_filter($filters, fn ($v) => $v !== 'all')));

        return $this->get($response->headers->get('Location'));
    }

    public function test_search_text_never_appears_in_an_address(): void
    {
        foreach (range(1, 30) as $i) {
            $this->booking(['full_name' => "Zola Mkhize {$i}", 'email' => "zola{$i}@example.com"]); // two pages
        }
        $this->actingAs($this->admin());

        $post = $this->post(route('admin.bookings.search'), ['q' => 'Zola Mkhize', 'status' => 'new', 'sort' => 'event']);
        $this->assertStringNotContainsString('Zola', $post->headers->get('Location'));
        $page = $this->get($post->headers->get('Location'))->assertOk()->assertSee('Zola Mkhize 1');
        preg_match_all('/(?:href|action)="([^"]*)"/', $page->getContent(), $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $url) {
            $this->assertStringNotContainsStringIgnoringCase('zola', urldecode(html_entity_decode($url)), "link {$url}");
        }
        $this->assertStringContainsString('page=2', $page->getContent(), 'pagination works without the search in the link');
        $this->get(route('admin.bookings.index', ['status' => 'new', 'sort' => 'event', 'page' => 2]))->assertSee('Zola Mkhize');

        // The CSV uses the saved search; its form sends no search text.
        $csv = $this->post(route('admin.bookings.export'), ['status' => 'new'])->assertOk()->streamedContent();
        $this->assertSame(31, substr_count($csv, "\n"), 'header and the 30 matching bookings');
        $this->assertStringContainsString('Filters: search, status=new', AdminAuditLog::where('action', 'bookings.export')->value('summary'));
        $this->assertStringNotContainsString('Zola', AdminAuditLog::where('action', 'bookings.export')->value('summary'));

        // An old-style link with the search in it: kept, but taken out of the address.
        $this->get('/admin/bookings?q=Pieter&status=new')->assertRedirect(route('admin.bookings.index', ['status' => 'new']));
        $this->get(route('admin.bookings.index', ['status' => 'new']))->assertDontSee('Zola Mkhize 1');

        // Clear forgets it.
        $this->get(route('admin.bookings.index', ['clear' => 1]))->assertRedirect(route('admin.bookings.index'));
        $this->get(route('admin.bookings.index'))->assertSee('Zola Mkhize 1');

        // Export by GET is gone.
        $this->get('/admin/bookings/export')->assertStatus(404);
    }

    public function test_track_looks_up_only_by_post_so_the_email_is_never_in_an_address(): void
    {
        $this->booking(['reference_number' => 'OCC-2026-7777AB', 'email' => 'guest@example.com']);
        $this->get('/track?reference_number=OCC-2026-7777AB&email=guest@example.com')
            ->assertRedirect(route('track', ['reference_number' => 'OCC-2026-7777AB']));
        $this->get('/track?reference_number=OCC-2026-7777AB')->assertOk()->assertSee('OCC-2026-7777AB')->assertDontSee('Received');
        $this->post('/track', ['reference_number' => 'OCC-2026-7777AB', 'email' => 'guest@example.com'])->assertOk()->assertSee('Received');
    }

    public function test_anonymise_and_delete_need_the_reference(): void
    {
        $b = $this->booking(['has_allergies' => 'yes', 'allergies' => 'Nuts']);
        BookingNote::create(['booking_id' => $b->id, 'author_email' => 'a', 'note' => 'Spoke to Thandi on 082 123 4567']);
        $this->actingAs($this->admin());

        $this->post(route('admin.bookings.anonymise', $b), ['confirm_reference' => 'WRONG', 'understood' => '1'])->assertSessionHasErrors('confirm_reference', null, 'anonymise');
        $this->assertSame('Thandi Guest', $b->fresh()->full_name);

        $this->post(route('admin.bookings.anonymise', $b), ['confirm_reference' => strtolower($b->reference_number), 'understood' => '1'])->assertRedirect();
        $b->refresh();
        $this->assertSame('Anonymised guest', $b->full_name);
        $this->assertSame('', $b->email);
        $this->assertNull($b->allergies);
        $this->assertNotNull($b->anonymised_at);
        $this->assertStringNotContainsString('Thandi', $b->notes()->first()->note);

        $this->delete(route('admin.bookings.destroy', $b), ['confirm_reference' => $b->reference_number])->assertSessionHasErrors('understood', null, 'delete');
        $this->delete(route('admin.bookings.destroy', $b), ['confirm_reference' => $b->reference_number, 'understood' => '1'])->assertRedirect(route('admin.bookings.index'));
        $this->assertNull(Booking::find($b->id));
        $this->assertSame(0, BookingNote::where('booking_id', $b->id)->count());
        $this->assertTrue(AdminAuditLog::where('action', 'booking.delete')->where('summary', 'like', $b->reference_number . '%')->exists());
    }

    // --- CSV ---------------------------------------------------------------------

    public function test_csv_blocks_formulas_and_leaves_out_allergies_unless_chosen(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", Csv::cell('=HYPERLINK("x")'));
        $this->assertSame("'+27 82", Csv::cell('+27 82'));
        $this->assertSame("'@SUM(A1)", Csv::cell('@SUM(A1)'));
        $this->assertSame('Plain', Csv::cell('Plain'));

        $this->booking(['full_name' => '=HYPERLINK("http://evil","click")', 'has_allergies' => 'yes', 'allergies' => 'Sesame']);
        $this->actingAs($this->admin());

        $csv = $this->post(route('admin.bookings.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringNotContainsString('Sesame', $csv);
        $this->assertStringNotContainsString('Allerg', $csv);

        $csv = $this->post(route('admin.bookings.export'), ['include_allergies' => 1])->streamedContent();
        $this->assertStringContainsString('Sesame', $csv);
        $this->assertSame(2, AdminAuditLog::where('action', 'bookings.export')->count());
        $this->assertStringContainsString('allergies included', AdminAuditLog::where('action', 'bookings.export')->latest('id')->value('summary'));
    }

    // --- Editors and preview -------------------------------------------------

    public function test_a_draft_dish_is_hidden_live_previewable_by_admins_and_shown_once_approved(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.dishes.store'), ['name' => 'Bobotie spring rolls', 'description' => 'Test dish.', 'status' => 'draft', 'display_order' => 1])->assertRedirect();
        $dish = Dish::where('name', 'Bobotie spring rolls')->firstOrFail();
        $this->assertSame('draft', $dish->status);
        $this->assertTrue(AdminAuditLog::where('action', 'dishes.create')->exists());

        $this->asProduction();
        $this->get('/')->assertDontSee('Bobotie spring rolls');
        $this->get('/?preview=1')->assertSee('Bobotie spring rolls')->assertSee('Admin preview')->assertSee('noindex', false);

        // A visitor adding ?preview=1 sees nothing extra.
        auth()->logout();
        $this->get('/?preview=1')->assertDontSee('Bobotie spring rolls')->assertDontSee('Admin preview');

        $this->actingAs($this->admin());
        $this->patch(route('admin.dishes.update', $dish->id), ['name' => 'Bobotie spring rolls', 'status' => 'approved'])->assertRedirect();
        auth()->logout();
        $this->get('/')->assertSee('Bobotie spring rolls');
    }

    public function test_an_faq_needs_an_answer_and_a_menu_needs_a_course_before_approval(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.faqs.store'), ['question' => 'Do you travel?', 'status' => 'approved'])->assertSessionHasErrors('answer');
        $this->post(route('admin.faqs.store'), ['question' => 'Do you travel?', 'answer' => 'Yes, across South Africa.', 'status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertTrue(Faq::where('question', 'Do you travel?')->where('status', 'approved')->exists());

        $this->post(route('admin.menus.store'), ['title' => 'Coastal table', 'status' => 'approved'])->assertSessionHasErrors('courses_text');
        $this->post(route('admin.menus.store'), ['title' => 'Coastal table', 'status' => 'draft',
            'courses_text' => "Starter | Snoek pâté | with sourdough\nLine fish\n\n"])->assertSessionHasNoErrors();
        $menu = SampleMenu::where('title', 'Coastal table')->firstOrFail();
        $this->assertSame([
            ['course' => 'Starter', 'dish' => 'Snoek pâté', 'note' => 'with sourdough'],
            ['course' => '', 'dish' => 'Line fish', 'note' => ''],
        ], $menu->courses);
        $this->get(route('admin.menus.edit', $menu->id))->assertOk()->assertSee("Starter | Snoek pâté | with sourdough\nLine fish", false);
        $this->delete(route('admin.menus.destroy', $menu->id), ['understood' => '1'])->assertRedirect();
        $this->assertNull(SampleMenu::find($menu->id));
    }

    public function test_draft_chefs_and_budget_bands_stay_off_the_live_site(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.chefs.store'), ['name' => 'Chef Draft Person', 'title' => 'Chef', 'bio' => 'Bio.', 'status' => 'draft'])->assertRedirect();
        $this->post(route('admin.settings.booking'), ['budget_bands' => "R5 000 – R10 000\nR10 000 – R20 000", 'status' => 'draft'])->assertRedirect();

        $this->asProduction();
        $this->get(route('chefs.show', 'chef-draft-person'))->assertNotFound();
        $this->get(route('chefs.show', ['chef-draft-person', 'preview' => 1]))->assertOk()->assertSee('Chef Draft Person');
        $this->get('/'); // a request without ?preview
        $this->assertSame([], \App\Support\BookingForm::budgetBands());

        $this->post(route('admin.settings.booking'), ['budget_bands' => "R5 000 – R10 000", 'status' => 'approved']);
        $this->assertSame(['R5 000 – R10 000'], \App\Support\BookingForm::budgetBands());
    }

    // --- Gallery uploads -----------------------------------------------------

    private function photoWithLocation(int $w = 3000, int $h = 2000): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 120, 60));
        ob_start();
        imagejpeg($img, null, 95);
        $jpeg = ob_get_clean();
        // Insert an EXIF (APP1) block with a GPS marker after the start-of-image bytes.
        $payload = "Exif\0\0" . 'GPSLatitude=33.9249S;GPSLongitude=18.4241E;Make=TestCam';
        $app1 = "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
        $path = tempnam(sys_get_temp_dir(), 'img') . '.jpg';
        file_put_contents($path, substr($jpeg, 0, 2) . $app1 . substr($jpeg, 2));

        return new UploadedFile($path, 'event.jpg', 'image/jpeg', null, true);
    }

    public function test_gallery_upload_needs_the_consent_tick_and_strips_location_data(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $fields = ['title' => 'Dinner in Franschhoek', 'alt_text' => 'Plated lamb', 'category' => 'events_and_celebrations'];

        $this->post(route('admin.gallery.store'), $fields + ['image' => $this->photoWithLocation()])->assertSessionHasErrors('consent');
        $this->assertSame(0, GalleryItem::count());

        $this->post(route('admin.gallery.store'), $fields + ['image' => $this->photoWithLocation(), 'consent' => '1'])->assertSessionHasNoErrors();
        $item = GalleryItem::sole();
        $this->assertFalse($item->is_published, 'uploads start as drafts');
        $this->assertNotNull($item->consent_confirmed_at);

        $stored = Storage::disk('public')->get(substr(parse_url($item->image_url, PHP_URL_PATH), strlen('/storage/')));
        $this->assertStringNotContainsString('GPSLatitude', $stored);
        $this->assertStringNotContainsString('Exif', $stored);
        $this->assertStringNotContainsString('TestCam', $stored);
        [$w, $h] = getimagesizefromstring($stored);
        $this->assertSame(2000, max($w, $h), 'scaled down');

        $this->asProduction();
        $this->get('/gallery')->assertDontSee('Dinner in Franschhoek');

        $this->delete(route('admin.gallery.destroy', $item), ['understood' => '1'])->assertRedirect();
        $this->assertSame(0, GalleryItem::count());
        $this->assertSame([], Storage::disk('public')->allFiles('gallery'));
    }

    // --- Security ------------------------------------------------------------

    public function test_every_admin_route_needs_a_signed_in_admin(): void
    {
        $open = ['admin.login', 'admin.login.submit', 'admin.logout'];
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! str_starts_with($route->uri(), 'admin') || in_array($name, $open, true)) {
                continue;
            }
            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $method = $route->methods()[0];
            $this->call($method, '/' . $uri)->assertRedirect(route('admin.login'));
            $this->assertContains('admin', $route->gatherMiddleware(), "{$name} uses the admin check");
            $checked++;
        }
        $this->assertGreaterThan(40, $checked);

        // A signed-in user who is not an active admin is turned away.
        AdminUser::query()->update(['is_active' => false]);
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_login_is_limited_per_account(): void
    {
        $user = $this->admin();
        $user->forceFill(['password' => Hash::make('a-real-long-passphrase')])->save();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'wrong-' . $i]);
        }
        $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'a-real-long-passphrase'])
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();
        $this->assertStringContainsString('Too many attempts', session('errors')->first('email'));
    }

    public function test_the_old_local_default_password_is_refused(): void
    {
        $this->assertNotNull(AdminPassword::problem('OlamiAdmin2026!'));
        $this->assertNotNull(AdminPassword::problem('short'));
        $this->assertNull(AdminPassword::problem('a-real-long-passphrase'));

        $this->app['env'] = 'production';
        putenv('ADMIN_PASSWORD');
        $this->expectException(\RuntimeException::class);
        app(\Database\Seeders\DatabaseSeeder::class)->run();
    }

    public function test_changing_the_password_signs_out_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->admin();
        DB::table('sessions')->insert([
            ['id' => 'other-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'mine', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'someone-else', 'user_id' => null, 'payload' => '', 'last_activity' => time()],
        ]);
        $token = $user->remember_token;

        AdminPassword::set($user, 'a-brand-new-passphrase', 'mine');

        $this->assertSame(['mine', 'someone-else'], DB::table('sessions')->orderBy('id')->pluck('id')->all());
        $this->assertNotSame($token, $user->fresh()->remember_token);
        $this->assertTrue(Hash::check('a-brand-new-passphrase', $user->fresh()->password));
    }

    public function test_password_change_in_settings_checks_rules(): void
    {
        $user = $this->admin();
        $user->forceFill(['password' => Hash::make('the-current-passphrase')])->save();
        $this->actingAs($user);

        $this->post(route('admin.settings.password'), ['current_password' => 'nope', 'password' => 'a-brand-new-passphrase', 'password_confirmation' => 'a-brand-new-passphrase'])
            ->assertSessionHasErrors('current_password');
        $this->post(route('admin.settings.password'), ['current_password' => 'the-current-passphrase', 'password' => 'OlamiAdmin2026!', 'password_confirmation' => 'OlamiAdmin2026!'])
            ->assertSessionHasErrors('password');
        $this->post(route('admin.settings.password'), ['current_password' => 'the-current-passphrase', 'password' => 'a-brand-new-passphrase', 'password_confirmation' => 'a-brand-new-passphrase'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('a-brand-new-passphrase', $user->fresh()->password));
        $this->assertTrue(AdminAuditLog::where('action', 'admin.password')->exists());
    }

    public function test_set_password_command_takes_hidden_input_and_never_prints_it(): void
    {
        $email = $this->admin()->email;

        $this->artisan('admin:set-password', ['email' => $email])
            ->expectsQuestion('New password (hidden, at least 12 characters)', 'short')
            ->expectsQuestion('Type it again', 'short')
            ->expectsOutputToContain('at least 12')
            ->assertExitCode(1);

        $this->artisan('admin:set-password', ['email' => $email])
            ->expectsQuestion('New password (hidden, at least 12 characters)', 'a-brand-new-passphrase')
            ->expectsQuestion('Type it again', 'a-different-passphrase')
            ->expectsOutputToContain('did not match')
            ->assertExitCode(1);

        $this->artisan('admin:set-password', ['email' => $email])
            ->expectsQuestion('New password (hidden, at least 12 characters)', 'a-brand-new-passphrase')
            ->expectsQuestion('Type it again', 'a-brand-new-passphrase')
            ->doesntExpectOutputToContain('a-brand-new-passphrase')
            ->expectsOutputToContain('Password changed')
            ->assertExitCode(0);
        $this->assertTrue(Hash::check('a-brand-new-passphrase', User::where('email', $email)->value('password')));

        $this->artisan('admin:set-password', ['email' => 'nobody@example.com'])->assertExitCode(1);
    }

    public function test_an_owner_can_switch_off_another_admin_but_not_themselves(): void
    {
        $owner = AdminUser::firstOrFail();
        $user = User::create(['name' => 'Temp', 'email' => 'temp-admin@olamichef.co.za', 'password' => Hash::make('a-real-long-passphrase')]);
        $other = AdminUser::create(['user_id' => $user->id, 'email' => $user->email, 'full_name' => 'Temp', 'role' => 'manager', 'is_active' => true]);
        $this->actingAs($this->admin());

        $this->patch(route('admin.settings.admins.toggle', $owner))->assertSessionHasErrors('admin');
        $this->patch(route('admin.settings.admins.toggle', $other))->assertRedirect();
        $this->assertFalse($other->fresh()->is_active);
        $this->assertTrue(AdminAuditLog::where('action', 'admin.toggle')->exists());

        auth()->logout();
        $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'a-real-long-passphrase']);
        $this->assertGuest();
    }

    public function test_the_deploy_reset_command_no_longer_changes_passwords(): void
    {
        $before = $this->admin()->password;
        putenv('ADMIN_PASSWORD=another-long-passphrase');
        $this->artisan('admin:reset-owner-password')->assertExitCode(0);
        putenv('ADMIN_PASSWORD');
        $this->assertSame($before, $this->admin()->fresh()->password);
    }

    public function test_logs_never_hold_guest_details(): void
    {
        $file = storage_path('logs/test-redaction-' . uniqid() . '.log');
        config(['logging.channels.redact_test' => [
            'driver' => 'single', 'path' => $file, 'level' => 'debug',
            'tap' => [\App\Logging\RedactGuestDetails::class],
        ]]);
        $log = Log::channel('redact_test');

        $log->debug('Guest ada@example.com rang from +27 82 123 4567 on 2026-12-22');
        $log->error('Failed', ['exception' => new \RuntimeException('Could not deliver to Ada <ada@example.com>')]);
        try {
            DB::table('bookings')->insert(['full_name' => 'Ada Lovelace', 'email' => 'ada@example.com']); // missing columns
        } catch (\Illuminate\Database\QueryException $e) {
            $log->error($e->getMessage(), ['exception' => $e]);
        }

        $text = file_get_contents($file);
        @unlink($file);
        $this->assertStringNotContainsString('ada@example.com', $text);
        $this->assertStringNotContainsString('123 4567', $text);
        $this->assertStringNotContainsString('Ada Lovelace', $text);
        $this->assertStringNotContainsString('Failing row', $text);
        $this->assertStringContainsString('2026-12-22', $text, 'dates are kept');
        $this->assertStringContainsString('Database error', $text);
    }

    public function test_admin_pages_render_and_are_not_cached_or_indexed(): void
    {
        $b = $this->booking();
        $chef = Chef::create(['slug' => 'c', 'name' => 'Chef A', 'title' => 'Chef', 'bio' => 'Bio', 'is_published' => false]);
        $this->actingAs($this->admin());

        foreach ([
            route('admin.dashboard'), route('admin.bookings.index'), route('admin.bookings.show', $b),
            route('admin.enquiries.index'), route('admin.dishes.index'), route('admin.dishes.create'),
            route('admin.dishes.edit', Dish::firstOrFail()->id), route('admin.menus.index'), route('admin.menus.create'),
            route('admin.faqs.index'), route('admin.faqs.edit', Faq::firstOrFail()->id), route('admin.chefs.index'),
            route('admin.chefs.create'), route('admin.chefs.edit', $chef), route('admin.gallery.index'),
            route('admin.services.index'), route('admin.content.index'), route('admin.settings.index'),
        ] as $url) {
            $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertSee('Olami admin')->assertDontSee('cdn.tailwindcss.com');
        }
        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_no_placeholder_draft_or_example_text_on_any_live_page(): void
    {
        $this->asProduction();
        $urls = ['/', '/about', '/experiences', '/sample-menus', '/chefs', '/gallery', '/contact', '/track', '/book', '/sitemap.xml'];
        foreach (Service::where('is_published', true)->pluck('slug') as $slug) {
            $urls[] = '/experiences/' . $slug;
        }
        $urls[] = '/book?service=luxury-villa-stays';
        $urls[] = '/book?service=private-chef-services';

        foreach ($urls as $url) {
            $response = $this->get($url);
            $this->assertContains($response->status(), [200, 302], $url);
            if ($response->status() !== 200) {
                continue;
            }
            $html = $response->getContent();
            // Visible text and link targets, without attribute names such as placeholder="".
            $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));
            foreach (['PLACEHOLDER', 'Placeholder', 'Draft', 'draft', 'Lorem', 'lorem', 'TEST', 'example.com', 'to be confirmed', 'TBC'] as $bad) {
                $this->assertStringNotContainsString($bad, $text, "{$url} shows \"{$bad}\"");
            }
            $this->assertStringNotContainsString('?preview=1', $html, $url);
        }
        // The pages that need drafts to exist are hidden, not empty.
        $this->get('/privacy')->assertNotFound();
    }

    public function test_placeholder_contact_details_are_hidden_on_the_live_site(): void
    {
        SiteSetting::updateOrCreate(['key' => 'contact_info'], ['is_public' => true, 'value' => [
            'business_name' => 'Olami Chef Collective', 'location' => 'Cape Town', 'operating_hours' => 'Daily',
            'concierge_email' => 'hello@example.com', 'concierge_phone' => '[PLACEHOLDER] phone', 'whatsapp_number' => '+27 82 000 0000',
        ]]);
        $this->asProduction();
        foreach (['/', '/contact', '/about'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('example.com')->assertDontSee('PLACEHOLDER')->assertDontSee('wa.me/27820000000');
        }
    }
}
