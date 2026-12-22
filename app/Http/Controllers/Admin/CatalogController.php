<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Chef;
use App\Models\ContactEnquiry;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    // --- CHEFS ---
    public function chefs()
    {
        $chefs = Chef::orderBy('display_order')->get();
        return view('admin.chefs.index', compact('chefs'));
    }

    public function storeChef(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:120'],
            'bio' => ['required', 'string', 'max:4000'],
            'background' => ['nullable', 'string', 'max:3000'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:70'],
            'specialties' => ['nullable', 'string'],
            'cuisine_expertise' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $photoUrl = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('chefs', 'public');
            $photoUrl = Storage::url($path);
        }

        $slug = Str::slug($validated['name']);
        if (Chef::where('slug', $slug)->exists()) {
            $slug .= '-' . random_int(100, 999);
        }

        Chef::create([
            'slug' => $slug,
            'name' => $validated['name'],
            'title' => $validated['title'],
            'bio' => $validated['bio'],
            'background' => $validated['background'] ?? '',
            'experience_years' => $validated['experience_years'],
            'specialties' => array_values(array_filter(array_map('trim', explode(',', $validated['specialties'] ?? '')))),
            'cuisine_expertise' => array_values(array_filter(array_map('trim', explode(',', $validated['cuisine_expertise'] ?? '')))),
            'photo_url' => $photoUrl,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published', true),
            'display_order' => Chef::count() + 1,
        ]);

        return back()->with('success', 'Chef profile added.');
    }

    public function toggleChef(Chef $chef)
    {
        $chef->update(['is_published' => !$chef->is_published]);
        return back()->with('success', 'Chef visibility updated.');
    }

    public function editChef(Chef $chef)
    {
        return view('admin.chefs.edit', compact('chef'));
    }

    public function updateChef(Request $request, Chef $chef)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:120'],
            'bio' => ['required', 'string', 'max:4000'],
            'background' => ['nullable', 'string', 'max:3000'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:70'],
            'specialties' => ['nullable', 'string'],
            'cuisine_expertise' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $data = [
            'name' => $validated['name'],
            'title' => $validated['title'],
            'bio' => $validated['bio'],
            'background' => $validated['background'] ?? '',
            'experience_years' => $validated['experience_years'],
            'specialties' => array_values(array_filter(array_map('trim', explode(',', $validated['specialties'] ?? '')))),
            'cuisine_expertise' => array_values(array_filter(array_map('trim', explode(',', $validated['cuisine_expertise'] ?? '')))),
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
        ];

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('chefs', 'public');
            $data['photo_url'] = Storage::url($path);
        }

        $chef->update($data);
        return redirect()->route('admin.chefs.index')->with('success', 'Chef profile updated.');
    }

    public function destroyChef(Chef $chef)
    {
        $chef->delete();
        return back()->with('success', 'Chef profile removed.');
    }

    // --- SERVICES ---
    public function services()
    {
        $services = Service::orderBy('display_order')->get();
        return view('admin.services.index', compact('services'));
    }

    public function storeService(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:3000'],
            'highlights' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:8192'],
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('services', 'public');
            $imageUrl = Storage::url($path);
        }

        $slug = Str::slug($validated['title']);
        if (Service::where('slug', $slug)->exists()) {
            $slug .= '-' . random_int(100, 999);
        }

        Service::create([
            'slug' => $slug,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'description' => $validated['description'],
            'highlights' => array_values(array_filter(array_map('trim', explode("\n", $validated['highlights'] ?? '')))),
            'image_url' => $imageUrl,
            'is_published' => true,
            'display_order' => Service::count() + 1,
        ]);

        return back()->with('success', 'Service added.');
    }

    public function updateService(Request $request, Service $service)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:3000'],
            'suits' => ['nullable', 'string', 'max:400'],
            'image' => ['nullable', 'image', 'max:8192'],
        ]);

        $data = [
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? '',
            'description' => $validated['description'],
            'suits' => filled($validated['suits'] ?? null) ? trim($validated['suits']) : null,
            'suits_approved' => $request->boolean('suits_approved'),
            'is_published' => $request->boolean('is_published'),
        ];

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('services', 'public');
            $data['image_url'] = Storage::url($path);
        }

        $service->update($data);
        return back()->with('success', 'Service updated.');
    }

    // --- GALLERY ---
    public function gallery()
    {
        $items = GalleryItem::orderBy('display_order')->get();
        $categories = GalleryItem::CATEGORIES;
        return view('admin.gallery.index', compact('items', 'categories'));
    }

    public function storeGallery(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'caption' => ['nullable', 'string', 'max:500'],
            'category' => ['required', 'in:' . implode(',', array_keys(GalleryItem::CATEGORIES))],
            'alt_text' => ['required', 'string', 'max:200'],
            'image' => ['required', 'image', 'max:8192'],
        ]);

        $path = $request->file('image')->store('gallery', 'public');

        GalleryItem::create([
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? '',
            'category' => $validated['category'],
            'alt_text' => $validated['alt_text'],
            'image_url' => Storage::url($path),
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => true,
            'display_order' => GalleryItem::count() + 1,
        ]);

        return back()->with('success', 'Gallery image uploaded.');
    }

    public function destroyGallery(GalleryItem $item)
    {
        $item->delete();
        return back()->with('success', 'Gallery image deleted.');
    }

    // --- WEBSITE CONTENT & TESTIMONIALS ---
    public function content()
    {
        $homepage = SiteSetting::getValue('homepage_content');
        $contact = SiteSetting::getValue('contact_info');
        $testimonials = Testimonial::latest()->get();
        $homepageCopy = SiteSetting::getValue('homepage');
        $services = Service::orderBy('display_order')->get();
        return view('admin.content.index', compact('homepage', 'homepageCopy', 'services', 'contact', 'testimonials'));
    }

    public function saveHomepage(Request $request)
    {
        $data = $request->validate([
            'hero_eyebrow' => ['required', 'string', 'max:160'],
            'hero_headline' => ['required', 'string', 'max:200'],
            'hero_subheadline' => ['required', 'string', 'max:500'],
            'intro_title' => ['required', 'string', 'max:160'],
            'intro_body' => ['required', 'string', 'max:1500'],
            'final_cta_title' => ['required', 'string', 'max:160'],
            'final_cta_body' => ['required', 'string', 'max:600'],
        ]);

        SiteSetting::updateOrCreate(
            ['key' => 'homepage_content'],
            ['value' => $data, 'is_public' => true]
        );

        return back()->with('success', 'Homepage content updated.');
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
        // Its title is the experience name (edited under Services).
        $panels = collect($current['panels'] ?? [])->values()->map(fn ($p, $i) => [
            'service' => $p['service'] ?? null,
            'title' => $p['title'] ?? null, // display only uses the experience name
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

        return back()->with('success', 'New homepage copy saved.');
    }

    public function saveContact(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:160'],
            'location' => ['required', 'string', 'max:160'],
            'concierge_email' => ['nullable', 'email', 'max:160'],
            'concierge_phone' => ['nullable', 'string', 'max:60'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'operating_hours' => ['required', 'string', 'max:160'],
        ]);

        SiteSetting::updateOrCreate(
            ['key' => 'contact_info'],
            ['value' => $data, 'is_public' => true]
        );

        return back()->with('success', 'Contact information updated.');
    }

    public function storeTestimonial(Request $request)
    {
        $data = $request->validate([
            'client_name' => ['required', 'string', 'max:120'],
            'client_context' => ['nullable', 'string', 'max:160'],
            'quote' => ['required', 'string', 'max:1000'],
        ]);

        Testimonial::create([
            ...$data,
            'is_approved' => false,
        ]);

        return back()->with('success', 'Testimonial added (pending approval).');
    }

    public function toggleTestimonial(Testimonial $testimonial)
    {
        $testimonial->update(['is_approved' => !$testimonial->is_approved]);
        return back()->with('success', 'Testimonial approval updated.');
    }

    public function destroyTestimonial(Testimonial $testimonial)
    {
        $testimonial->delete();
        return back()->with('success', 'Testimonial removed.');
    }

    // --- SETTINGS ---
    public function settings(Request $request)
    {
        $currentAdmin = $request->attributes->get('adminUser');
        $admins = AdminUser::orderBy('created_at')->get();
        $notifications = SiteSetting::getValue('notification_settings', [
            'owner_notification_email' => '',
            'email_notifications_enabled' => true,
        ]);

        $budgetBands = \App\Support\BookingForm::budgetBands();

        return view('admin.settings.index', compact('currentAdmin', 'admins', 'notifications', 'budgetBands'));
    }

    public function saveNotifications(Request $request)
    {
        $validated = $request->validate([
            'owner_notification_email' => ['nullable', 'email', 'max:160'],
        ]);

        SiteSetting::updateOrCreate(
            ['key' => 'notification_settings'],
            [
                'is_public' => false,
                'value' => [
                    'owner_notification_email' => $validated['owner_notification_email'] ?? '',
                    'email_notifications_enabled' => $request->boolean('email_notifications_enabled'),
                ],
            ]
        );

        return back()->with('success', 'Notification settings saved.');
    }

    /**
     * Budget bands for the booking form, one per line, written by the owner
     * (none are invented). While the list is empty the budget question is
     * hidden on the live site.
     */
    public function saveBookingSettings(Request $request)
    {
        $validated = $request->validate([
            'budget_bands' => ['nullable', 'string', 'max:2000'],
        ]);

        $bands = collect(preg_split('/\R/', (string) ($validated['budget_bands'] ?? '')))
            ->map(fn ($b) => trim($b))
            ->filter()
            ->unique()
            ->take(12)
            ->values()
            ->all();

        $setting = SiteSetting::firstOrNew(['key' => 'booking_settings']);
        $setting->is_public = false;
        $setting->value = array_merge((array) ($setting->value ?? []), ['budget_bands' => $bands]);
        $setting->save();

        return back()->with('success', $bands ? 'Budget bands saved.' : 'Budget bands cleared: the budget question is hidden.');
    }


    public function storeAdmin(Request $request)
    {
        $currentAdmin = $request->attributes->get('adminUser');
        if ($currentAdmin->role !== 'owner') {
            abort(403, 'Owner access required.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:owner,manager'],
        ]);

        $user = User::create([
            'name' => $validated['full_name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        AdminUser::create([
            'user_id' => $user->id,
            'email' => $validated['email'],
            'full_name' => $validated['full_name'],
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Administrator account created.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();
        if (!$user || !Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => Hash::make($validated['password'])]);
        return back()->with('success', 'Your password has been updated.');
    }

    // --- CONTACT ENQUIRIES INBOX ---
    public function enquiries()
    {
        $enquiries = ContactEnquiry::latest()->paginate(20);
        return view('admin.enquiries.index', compact('enquiries'));
    }

    public function toggleEnquiry(ContactEnquiry $enquiry)
    {
        $enquiry->update(['is_read' => !$enquiry->is_read]);
        return back()->with('success', 'Enquiry status updated.');
    }

    public function destroyEnquiry(ContactEnquiry $enquiry)
    {
        $enquiry->delete();
        return back()->with('success', 'Enquiry deleted.');
    }
}
