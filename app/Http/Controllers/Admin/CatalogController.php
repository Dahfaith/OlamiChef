<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AdminUser;
use App\Models\Chef;
use App\Models\ContactEnquiry;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\AdminPassword;
use App\Support\Audit;
use App\Support\BookingForm;
use App\Support\ImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    private const DRAFT_APPROVED = ['draft' => 'Draft', 'approved' => 'Approved'];

    private static function list(?string $text): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $text))));
    }

    // --- CHEFS ---------------------------------------------------------

    public function chefs()
    {
        return view('admin.chefs.index', ['chefs' => Chef::orderBy('display_order')->orderBy('id')->get()]);
    }

    public function createChef()
    {
        return view('admin.chefs.edit', ['chef' => new Chef(['is_published' => false])]);
    }

    private function chefRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:120'],
            'bio' => ['required', 'string', 'max:4000'],
            'background' => ['nullable', 'string', 'max:3000'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:70'],
            'specialties' => ['nullable', 'string', 'max:500'],
            'cuisine_expertise' => ['nullable', 'string', 'max:500'],
            'region' => ['nullable', Rule::in(array_keys(config('olami.regions')))],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', Rule::in(array_keys(self::DRAFT_APPROVED))],
            'photo' => ['nullable', ...ImageUpload::RULES],
        ];
    }

    private function chefData(Request $request, array $v): array
    {
        return [
            'name' => $v['name'],
            'title' => $v['title'],
            'bio' => $v['bio'],
            'background' => $v['background'] ?? '',
            'experience_years' => (int) ($v['experience_years'] ?? 0),
            'specialties' => self::list($v['specialties'] ?? ''),
            'cuisine_expertise' => self::list($v['cuisine_expertise'] ?? ''),
            'region' => $v['region'] ?? null,
            'display_order' => (int) ($v['display_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $v['status'] === 'approved',
        ];
    }

    public function storeChef(Request $request)
    {
        $v = $request->validate($this->chefRules());
        $data = $this->chefData($request, $v);
        if ($request->hasFile('photo')) {
            try {
                $data['photo_url'] = ImageUpload::store($request->file('photo'), 'chefs');
            } catch (\RuntimeException $e) {
                return back()->withInput()->withErrors(['photo' => $e->getMessage()]);
            }
        }
        $slug = Str::slug($v['name']) ?: Str::random(6);
        for ($base = $slug, $i = 2; Chef::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }
        $chef = Chef::create($data + ['slug' => $slug]);
        Audit::record('chef.create', $chef, "Chef \"{$chef->name}\" added as " . ($chef->is_published ? 'Approved' : 'Draft'));

        return redirect()->route('admin.chefs.edit', $chef)->with('success', 'Chef saved.');
    }

    public function editChef(Chef $chef)
    {
        return view('admin.chefs.edit', compact('chef'));
    }

    public function updateChef(Request $request, Chef $chef)
    {
        $v = $request->validate($this->chefRules());
        $data = $this->chefData($request, $v);
        if ($request->hasFile('photo')) {
            try {
                $data['photo_url'] = ImageUpload::store($request->file('photo'), 'chefs');
            } catch (\RuntimeException $e) {
                return back()->withInput()->withErrors(['photo' => $e->getMessage()]);
            }
            ImageUpload::delete($chef->photo_url);
        }
        $was = $chef->is_published;
        $chef->update($data);
        Audit::record('chef.update', $chef, "Chef \"{$chef->name}\"" . ($was !== $chef->is_published ? ': ' . ($chef->is_published ? 'Draft to Approved' : 'Approved to Draft') : ' edited'));

        return back()->with('success', 'Chef saved.');
    }

    public function destroyChef(Request $request, Chef $chef)
    {
        $request->validate(['understood' => ['accepted']], ['understood.accepted' => 'Tick the box to confirm.']);
        ImageUpload::delete($chef->photo_url);
        $name = $chef->name;
        $chef->delete();
        Audit::record('chef.delete', null, "Chef \"{$name}\" deleted.");

        return redirect()->route('admin.chefs.index')->with('success', 'Chef removed.');
    }

    // --- EXPERIENCES (services) -----------------------------------------

    public function services()
    {
        return view('admin.services.index', ['services' => Service::orderBy('display_order')->get()]);
    }

    public function updateService(Request $request, Service $service)
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:3000'],
            'suits' => ['nullable', 'string', 'max:400'],
            'image' => ['nullable', ...ImageUpload::RULES],
        ]);

        $data = [
            'title' => $v['title'],
            'subtitle' => $v['subtitle'] ?? '',
            'description' => $v['description'],
            'suits' => filled($v['suits'] ?? null) ? trim($v['suits']) : null,
            'suits_approved' => $request->boolean('suits_approved') && filled($v['suits'] ?? null),
            'is_published' => $request->boolean('is_published'),
        ];
        if ($request->hasFile('image')) {
            try {
                $data['image_url'] = ImageUpload::store($request->file('image'), 'services');
            } catch (\RuntimeException $e) {
                return back()->withInput()->withErrors(['image' => $e->getMessage()]);
            }
            ImageUpload::delete($service->image_url);
        }

        $service->update($data);
        Audit::record('service.update', $service, "Experience \"{$service->title}\" edited" . ($service->suits_approved ? ' (who it suits: approved)' : ''));

        return back()->with('success', "“{$service->title}” saved.");
    }

    // --- GALLERY ---------------------------------------------------------

    public function gallery()
    {
        return view('admin.gallery.index', [
            'items' => GalleryItem::orderBy('is_published')->orderBy('display_order')->orderByDesc('id')->get(),
            'categories' => GalleryItem::CATEGORIES,
            'chefs' => Chef::orderBy('name')->pluck('name', 'id'),
            'canProcess' => ImageUpload::available(),
        ]);
    }

    public function storeGallery(Request $request)
    {
        $v = $request->validate([
            'image' => ['required', ...ImageUpload::RULES],
            'title' => ['required', 'string', 'max:160'],
            'alt_text' => ['required', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:500'],
            'category' => ['required', Rule::in(array_keys(GalleryItem::CATEGORIES))],
            'chef_id' => ['nullable', 'integer', 'exists:chefs,id'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'Confirm the photo is from a real Olami event and that everyone shown agreed to it being used.',
            'image.dimensions' => 'Use a photo at least 400 pixels wide and 300 high.',
            'alt_text.required' => 'Describe the photo for people who can’t see it.',
        ]);

        try {
            $url = ImageUpload::store($request->file('image'), 'gallery');
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['image' => $e->getMessage()]);
        }

        $admin = $request->attributes->get('adminUser');
        $item = GalleryItem::create([
            'title' => $v['title'],
            'caption' => $v['caption'] ?? '',
            'category' => $v['category'],
            'alt_text' => $v['alt_text'],
            'chef_id' => $v['chef_id'] ?? null,
            'image_url' => $url,
            'is_featured' => false,
            'is_published' => false, // always starts as a draft
            'display_order' => (int) GalleryItem::max('display_order') + 1,
            'consent_confirmed_at' => now(),
            'consent_confirmed_by' => $admin?->email,
        ]);
        Audit::record('gallery.upload', $item, "Photo \"{$item->title}\" uploaded as Draft (event and consent confirmed).");

        return back()->with('success', 'Photo uploaded as a draft. Preview it, then approve it to show it on the site.');
    }

    public function updateGallery(Request $request, GalleryItem $item)
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'alt_text' => ['required', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:500'],
            'category' => ['required', Rule::in(array_keys(GalleryItem::CATEGORIES))],
            'chef_id' => ['nullable', 'integer', 'exists:chefs,id'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['required', Rule::in(array_keys(self::DRAFT_APPROVED))],
            'consent' => [Rule::requiredIf(fn () => $request->input('status') === 'approved' && ! $item->consent_confirmed_at), 'nullable', 'accepted'],
        ], ['consent.required' => 'Before approving, confirm the photo is from a real Olami event and that everyone shown agreed.']);

        $was = $item->is_published;
        $data = [
            'title' => $v['title'], 'alt_text' => $v['alt_text'], 'caption' => $v['caption'] ?? '',
            'category' => $v['category'], 'chef_id' => $v['chef_id'] ?? null,
            'display_order' => (int) ($v['display_order'] ?? $item->display_order),
            'is_published' => $v['status'] === 'approved',
            'is_featured' => $request->boolean('is_featured'),
        ];
        if ($request->boolean('consent') && ! $item->consent_confirmed_at) {
            $data['consent_confirmed_at'] = now();
            $data['consent_confirmed_by'] = $request->attributes->get('adminUser')?->email;
        }
        $item->update($data);
        Audit::record('gallery.update', $item, "Photo \"{$item->title}\"" . ($was !== $item->is_published ? ': ' . ($item->is_published ? 'Draft to Approved' : 'Approved to Draft') : ' edited'));

        return back()->with('success', 'Photo saved.');
    }

    public function destroyGallery(Request $request, GalleryItem $item)
    {
        $request->validate(['understood' => ['accepted']], ['understood.accepted' => 'Tick the box to confirm.']);
        // Library photos (in /images) are part of the site; only uploads are removed from disk.
        ImageUpload::delete($item->image_url);
        $title = $item->title;
        $item->delete();
        Audit::record('gallery.delete', null, "Photo \"{$title}\" deleted.");

        return back()->with('success', 'Photo deleted.');
    }

    // --- WEBSITE CONTENT & TESTIMONIALS ---------------------------------

    public function content()
    {
        return view('admin.content.index', [
            'homepageCopy' => SiteSetting::getValue('homepage'),
            'services' => Service::orderBy('display_order')->get(),
            'contact' => SiteSetting::getValue('contact_info'),
            'testimonials' => Testimonial::latest()->get(),
        ]);
    }

    /** Copy for the redesigned homepage (the "homepage" setting). */
    public function saveHomepageCopy(Request $request)
    {
        $current = SiteSetting::getValue('homepage');
        $panelCount = count($current['panels'] ?? []);
        $stepCount = count($current['steps'] ?? []);

        $data = $request->validate([
            'hero_title' => ['required', 'string', 'max:120'],
            'hero_intro' => ['required', 'string', 'max:240'],
            'panels' => ['required', 'array', 'size:' . $panelCount],
            'panels.*.body' => ['required', 'string', 'max:240'],
            'steps' => ['required', 'array', 'size:' . $stepCount],
            'steps.*.title' => ['required', 'string', 'max:40'],
            'steps.*.body' => ['required', 'string', 'max:200'],
            'enquiry_title' => ['required', 'string', 'max:120'],
            'story_title' => ['nullable', 'string', 'max:120'],
            'story_body' => ['nullable', 'string', 'max:4000'],
        ]);

        // Which experience each panel links to is fixed; only the text changes.
        $panels = collect($current['panels'] ?? [])->values()->map(fn ($p, $i) => [
            'service' => $p['service'] ?? null,
            'title' => $p['title'] ?? null,
            'body' => trim($data['panels'][$i]['body']),
        ])->all();
        $steps = collect($data['steps'])->values()->map(fn ($s) => [
            'title' => trim($s['title']),
            'body' => trim($s['body']),
        ])->all();

        SiteSetting::updateOrCreate(['key' => 'homepage'], [
            'is_public' => true,
            'value' => array_merge($current, [
                'hero_title' => trim($data['hero_title']),
                'hero_intro' => trim($data['hero_intro']),
                'panels' => $panels,
                'steps' => $steps,
                'enquiry_title' => trim($data['enquiry_title']),
                'story_title' => trim((string) ($data['story_title'] ?? '')),
                'story_body' => trim((string) ($data['story_body'] ?? '')),
            ]),
        ]);
        Audit::record('content.homepage', null, 'Homepage copy edited.');

        return back()->with('success', 'Homepage copy saved.');
    }

    public function saveContact(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:160'],
            'location' => ['required', 'string', 'max:160'],
            'concierge_email' => ['nullable', 'email', 'max:160'],
            'concierge_phone' => ['nullable', 'string', 'max:60'],
            'whatsapp_number' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9 ()\-]{8,}$/'],
            'instagram_url' => ['nullable', 'url:https', 'max:255'],
            'linkedin_url' => ['nullable', 'url:https', 'max:255'],
            'operating_hours' => ['required', 'string', 'max:160'],
        ], ['whatsapp_number.regex' => 'Enter the WhatsApp number with its country code, e.g. +27 82 000 0000.']);

        SiteSetting::updateOrCreate(['key' => 'contact_info'], ['value' => $data, 'is_public' => true]);
        Audit::record('content.contact', null, 'Contact details edited.');

        return back()->with('success', 'Contact details saved.');
    }

    public function storeTestimonial(Request $request)
    {
        $data = $request->validate([
            'client_name' => ['required', 'string', 'max:120'],
            'client_context' => ['nullable', 'string', 'max:160'],
            'quote' => ['required', 'string', 'max:1000'],
            'real' => ['accepted'],
        ], ['real.accepted' => 'Only add words a real guest wrote, with their permission to publish them.']);

        $t = Testimonial::create([...collect($data)->except('real')->all(), 'is_approved' => false]);
        Audit::record('testimonial.create', $t, 'Testimonial added as Draft.');

        return back()->with('success', 'Testimonial added as a draft.');
    }

    public function toggleTestimonial(Testimonial $testimonial)
    {
        $testimonial->update(['is_approved' => ! $testimonial->is_approved]);
        Audit::record('testimonial.update', $testimonial, 'Testimonial ' . ($testimonial->is_approved ? 'approved' : 'set to draft') . '.');

        return back()->with('success', 'Testimonial ' . ($testimonial->is_approved ? 'approved.' : 'set to draft.'));
    }

    public function destroyTestimonial(Testimonial $testimonial)
    {
        $testimonial->delete();
        Audit::record('testimonial.delete', null, 'Testimonial deleted.');

        return back()->with('success', 'Testimonial removed.');
    }

    // --- SETTINGS ---------------------------------------------------------

    public function settings(Request $request)
    {
        return view('admin.settings.index', [
            'currentAdmin' => $request->attributes->get('adminUser'),
            'admins' => AdminUser::with('user')->orderBy('created_at')->get(),
            'notifications' => SiteSetting::getValue('notification_settings', ['owner_notification_email' => '', 'email_notifications_enabled' => true]),
            'budgetBands' => BookingForm::savedBudgetBands(),
            'budgetApproved' => BookingForm::budgetBandsApproved(),
            'emailOn' => \App\Support\Mailer::canSend(),
            'audit' => AdminAuditLog::latest()->orderByDesc('id')->take(60)->get(),
        ]);
    }

    public function saveNotifications(Request $request)
    {
        $validated = $request->validate(['owner_notification_email' => ['nullable', 'email', 'max:160']]);

        SiteSetting::updateOrCreate(['key' => 'notification_settings'], [
            'is_public' => false,
            'value' => [
                'owner_notification_email' => $validated['owner_notification_email'] ?? '',
                'email_notifications_enabled' => $request->boolean('email_notifications_enabled'),
            ],
        ]);
        Audit::record('settings.notifications', null, 'Notification settings edited.');

        return back()->with('success', 'Notification settings saved.');
    }

    /**
     * Budget bands for the booking form, one per line, written by the owner
     * (none are invented). Guests see them only once they are approved.
     */
    public function saveBookingSettings(Request $request)
    {
        $validated = $request->validate([
            'budget_bands' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(array_keys(self::DRAFT_APPROVED))],
        ]);

        $bands = collect(preg_split('/\R/', (string) ($validated['budget_bands'] ?? '')))
            ->map(fn ($b) => trim($b))->filter()->unique()->take(12)->values()->all();
        $approved = ($validated['status'] ?? 'draft') === 'approved' && $bands !== [];

        $setting = SiteSetting::firstOrNew(['key' => 'booking_settings']);
        $setting->is_public = false;
        $setting->value = array_merge((array) ($setting->value ?? []), ['budget_bands' => $bands, 'budget_bands_approved' => $approved]);
        $setting->save();
        Audit::record('settings.budget', null, count($bands) . ' budget band(s) saved as ' . ($approved ? 'Approved' : 'Draft') . '.');

        return back()->with('success', match (true) {
            $bands === [] => 'Budget bands cleared: the budget question is hidden.',
            $approved => 'Budget bands approved: guests now see the budget question.',
            default => 'Budget bands saved as a draft: guests don’t see them yet.',
        });
    }

    public function storeAdmin(Request $request)
    {
        $currentAdmin = $request->attributes->get('adminUser');
        abort_unless($currentAdmin?->role === 'owner', 403, 'Owner access required.');

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', function ($attr, $value, $fail) {
                if ($problem = AdminPassword::problem((string) $value)) {
                    $fail($problem);
                }
            }],
            'role' => ['required', 'in:owner,manager'],
        ]);

        $user = User::create(['name' => $validated['full_name'], 'email' => $validated['email'], 'password' => Hash::make($validated['password'])]);
        $admin = AdminUser::create(['user_id' => $user->id, 'email' => $validated['email'], 'full_name' => $validated['full_name'], 'role' => $validated['role'], 'is_active' => true]);
        Audit::record('admin.create', $admin, "Admin account {$admin->email} created ({$admin->role}).");

        return back()->with('success', 'Administrator account created.');
    }

    /** Owners can switch another admin account off (and back on). Never their own. */
    public function toggleAdmin(Request $request, AdminUser $admin)
    {
        $current = $request->attributes->get('adminUser');
        abort_unless($current?->role === 'owner', 403, 'Owner access required.');
        if ($admin->id === $current->id) {
            return back()->withErrors(['admin' => 'You can’t switch off your own account.']);
        }

        $admin->update(['is_active' => ! $admin->is_active]);
        if (! $admin->is_active && config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))->where('user_id', $admin->user_id)->delete();
        }
        Audit::record('admin.toggle', $admin, "Admin account {$admin->email} " . ($admin->is_active ? 'switched on' : 'switched off') . '.');

        return back()->with('success', $admin->is_active ? 'Account switched on.' : 'Account switched off. It can no longer sign in.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', function ($attr, $value, $fail) use ($user) {
                if ($problem = AdminPassword::problem((string) $value, $user)) {
                    $fail($problem);
                }
            }],
        ]);

        if (! $user || ! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is not right.']);
        }

        AdminPassword::set($user, $validated['password'], $request->session()->getId());
        // This session stays signed in; every other one is signed out.
        $request->session()->put('password_hash_' . Auth::getDefaultDriver(), $user->getAuthPassword());
        Audit::record('admin.password', $request->attributes->get('adminUser'), 'Password changed; other sessions signed out.');

        return back()->with('success', 'Password changed. You have been signed out everywhere else.');
    }

    // --- CONTACT ENQUIRIES ------------------------------------------------

    public function enquiries()
    {
        return view('admin.enquiries.index', ['enquiries' => ContactEnquiry::latest()->paginate(20)]);
    }

    public function toggleEnquiry(ContactEnquiry $enquiry)
    {
        $enquiry->update(['is_read' => ! $enquiry->is_read]);

        return back()->with('success', $enquiry->is_read ? 'Marked as read.' : 'Marked as unread.');
    }

    public function destroyEnquiry(Request $request, ContactEnquiry $enquiry)
    {
        $request->validate(['understood' => ['accepted']], ['understood.accepted' => 'Tick the box to confirm.']);
        $id = $enquiry->id;
        $enquiry->delete();
        Audit::record('enquiry.delete', null, "Contact message #{$id} deleted.");

        return back()->with('success', 'Message deleted.');
    }
}
