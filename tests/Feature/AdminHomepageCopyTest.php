<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHomepageCopyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', AdminUser::first()->email)->first();
    }

    private function payload(array $overrides = []): array
    {
        $copy = SiteSetting::getValue('homepage');

        return array_replace_recursive([
            'hero_title' => $copy['hero_title'],
            'hero_intro' => $copy['hero_intro'],
            'panels' => collect($copy['panels'])->map(fn ($p) => ['title' => $p['title'], 'body' => $p['body']])->all(),
            'steps' => $copy['steps'],
            'enquiry_title' => $copy['enquiry_title'],
            'story_title' => '',
            'story_body' => '',
        ], $overrides);
    }

    public function test_guests_cannot_save_copy(): void
    {
        $this->post(route('admin.content.homepage-copy'), $this->payload())->assertRedirect(route('admin.login'));
    }

    public function test_admin_page_shows_the_new_copy_form(): void
    {
        $this->actingAs($this->admin())->get(route('admin.content.index'))
            ->assertOk()
            ->assertSee('New homepage copy (redesign)')
            ->assertSee('A tasting menu cooked and served in your own home', false);
    }

    public function test_saved_copy_shows_on_the_homepage_and_keeps_panel_links(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.content.homepage-copy'), $this->payload([
                'hero_intro' => 'Edited hero line.',
                'panels' => [1 => ['title' => 'Milestones', 'body' => 'Edited panel body.']],
                'story_title' => 'Meet Chef Olami',
                'story_body' => "First paragraph.\n\nSecond paragraph.",
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $copy = SiteSetting::getValue('homepage');
        $this->assertSame('celebrations-and-special-occasions', $copy['panels'][1]['service']);

        $this->app['env'] = 'production';
        $this->get('/')
            ->assertSee('Edited hero line.')
            // Panel names come from the experience, never from the copy form.
            ->assertSee('Edited panel body.')
            ->assertSee('Celebrations')
            ->assertDontSee('Milestones')
            ->assertSee(route('experiences.show', 'celebrations-and-special-occasions'))
            ->assertSee('Meet Chef Olami')
            ->assertSee('<p>Second paragraph.</p>', false)
            ->assertDontSee('[PLACEHOLDER]');
    }

    public function test_copy_is_validated(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.content.homepage-copy'), $this->payload(['hero_title' => '', 'panels' => [0 => ['body' => str_repeat('x', 300)]]]))
            ->assertSessionHasErrors(['hero_title', 'panels.0.body']);
    }

    public function test_old_homepage_setting_is_untouched(): void
    {
        $before = SiteSetting::getValue('homepage_content');
        $this->actingAs($this->admin())->post(route('admin.content.homepage-copy'), $this->payload(['hero_intro' => 'Changed.']));

        $this->assertSame($before, SiteSetting::getValue('homepage_content'));
    }
}
