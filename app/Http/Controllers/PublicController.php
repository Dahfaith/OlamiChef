<?php

namespace App\Http\Controllers;

use App\Models\Chef;
use App\Models\Dish;
use App\Models\Faq;
use App\Models\ContactEnquiry;
use App\Models\GalleryItem;
use App\Models\SampleMenu;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Support\Content;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        $drafts = Content::drafts();
        $copy = SiteSetting::getValue('homepage');
        $services = Service::where('is_published', true)->orderBy('display_order')->get();
        $bySlug = $services->keyBy('slug');

        // Four experience panels. Tone and photo are fixed per position; a
        // panel whose experience is unpublished or has no copy is left out.
        $look = [
            ['tone' => 'saffron', 'photo' => 'home-kitchen-cooking'],
            ['tone' => 'aubergine', 'photo' => null],
            ['tone' => 'blush', 'photo' => null],
            ['tone' => 'ember', 'photo' => 'salmon-quinoa-bowl'],
        ];
        $panels = collect($copy['panels'] ?? [])
            ->values()
            // One name per experience: the panel title is the experience's name.
            ->map(fn ($p, $i) => $bySlug->has($p['service'] ?? '') && filled($p['body'] ?? null)
                ? [...$p, 'title' => $bySlug[$p['service']]->title, ...($look[$i] ?? ['tone' => 'light', 'photo' => null])]
                : null)
            ->filter()
            ->take(4)
            ->values();

        $dishes = Dish::forHomepage();
        $regions = collect(config('olami.regions'))
            ->only($dishes->pluck('region')->filter()->unique()->all());

        $chefs = Chef::visible()
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->take(4)
            ->get();

        $story = [
            'title' => trim((string) ($copy['story_title'] ?? '')),
            'body' => trim((string) ($copy['story_body'] ?? '')),
        ];
        $hasStory = $story['body'] !== '';

        $gallery = GalleryItem::visible()
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->take(5)
            ->get();

        $faqs = Faq::visible()->orderBy('display_order')->orderBy('id')->get();

        $steps = collect($copy['steps'] ?? [])
            ->filter(fn ($s) => filled($s['title'] ?? null) && filled($s['body'] ?? null))
            ->values();

        $show = [
            'dishes' => $dishes->isNotEmpty(),
            'panels' => $panels->isNotEmpty(),
            'story' => $hasStory || $chefs->isNotEmpty() || $drafts,
            'steps' => $steps->isNotEmpty(),
            'gallery' => $gallery->isNotEmpty() || $drafts,
            'faqs' => $faqs->isNotEmpty(),
        ];

        return view('home', compact(
            'drafts', 'copy', 'services', 'panels', 'dishes', 'regions',
            'chefs', 'story', 'hasStory', 'gallery', 'faqs', 'steps', 'show'
        ));
    }

    public function about()
    {
        $legacy = SiteSetting::getValue('homepage_content');
        $copy = SiteSetting::getValue('homepage');
        $steps = collect($copy['steps'] ?? [])->filter(fn ($s) => filled($s['title'] ?? null) && filled($s['body'] ?? null))->values();
        $chefCount = Chef::where('is_published', true)->count();

        return view('about', [
            'statement' => trim((string) ($legacy['intro_body'] ?? '')),
            'story' => ['title' => trim((string) ($copy['story_title'] ?? '')), 'body' => trim((string) ($copy['story_body'] ?? ''))],
            'steps' => $steps,
            'chefCount' => $chefCount,
            'drafts' => Content::drafts(),
        ]);
    }

    public function experiences()
    {
        $services = Service::where('is_published', true)->orderBy('display_order')->get();

        return view('experiences.index', compact('services'));
    }

    public function experienceShow(string $slug)
    {
        $service = Service::where('slug', $slug)->where('is_published', true)->firstOrFail();
        $others = Service::where('is_published', true)->where('id', '!=', $service->id)->orderBy('display_order')->get();
        // Three related experiences: the ones that follow this one in the list.
        $position = Service::where('is_published', true)->orderBy('display_order')->pluck('id')->search($service->id);
        $related = $others->slice($position)->concat($others->take($position))->take(3)->values();

        $copy = SiteSetting::getValue('homepage');
        $steps = collect($copy['steps'] ?? [])->filter(fn ($s) => filled($s['title'] ?? null) && filled($s['body'] ?? null))->values();
        $menus = SampleMenu::visible()->where('service_id', $service->id)->orderBy('display_order')->take(2)->get();

        return view('experiences.show', compact('service', 'related', 'steps', 'menus'));
    }

    public function chefs(Request $request)
    {
        $allChefs = Chef::visible()->orderByDesc('is_featured')->orderBy('display_order')->get();
        $cuisines = $allChefs
            ->flatMap(fn ($c) => $c->cuisine_expertise ?? [])
            ->unique()
            ->sort()
            ->values();

        $selectedCuisine = $request->query('cuisine', 'All');
        $chefs = $selectedCuisine === 'All'
            ? $allChefs
            : $allChefs->filter(fn ($c) => in_array($selectedCuisine, $c->cuisine_expertise ?? []))->values();

        return view('chefs.index', [
            'chefs' => $chefs,
            'cuisines' => $cuisines,
            'selectedCuisine' => $selectedCuisine,
            'hasChefs' => $allChefs->isNotEmpty(),
            'drafts' => Content::drafts(),
        ]);
    }

    public function chefShow(string $slug)
    {
        $chef = Chef::visible()->where('slug', $slug)->firstOrFail();
        $menus = SampleMenu::visible()->where('chef_id', $chef->id)->orderBy('display_order')->get();
        $photos = $chef->galleryItems()->visible()->orderBy('display_order')->take(6)->get();

        return view('chefs.show', compact('chef', 'menus', 'photos'));
    }

    public function menus()
    {
        $menus = SampleMenu::visible()->with(['service', 'chef'])->orderBy('display_order')->get();

        return view('menus.index', ['menus' => $menus, 'drafts' => Content::drafts()]);
    }

    public function gallery(Request $request)
    {
        $selectedCategory = $request->query('category', 'all');
        $published = GalleryItem::visible()->orderBy('display_order')->get();
        $items = $selectedCategory === 'all'
            ? $published
            : $published->where('category', $selectedCategory)->values();
        // Only categories that have photos get a filter.
        $categories = collect(GalleryItem::CATEGORIES)->only($published->pluck('category')->unique()->all());

        return view('gallery', [
            'items' => $items,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'hasPhotos' => $published->isNotEmpty(),
            'drafts' => Content::drafts(),
        ]);
    }

    public function privacy()
    {
        abort_unless(Content::privacyVisible(), 404);

        return view('privacy', ['contact' => Content::contactInfo()]);
    }

    public function contact()
    {
        $contactInfo = Content::contactInfo();
        return view('contact', compact('contactInfo'));
    }

    /**
     * Track a booking: needs both the reference and the email address used,
     * so changing or guessing a reference alone shows nothing. The form
     * posts (the email address never goes in a URL); the old GET links keep
     * working. Lookups are rate limited on the POST route.
     */
    public function trackBooking(Request $request)
    {
        // Look-ups are POST only, so a guest's email never sits in an address
        // (web server error logs keep full addresses). An old-style link with
        // the email in it just opens the form, keeping only the reference.
        if ($request->isMethod('GET') && $request->query->has('email')) {
            return redirect()->route('track', array_filter(['reference_number' => (string) $request->query('reference_number', '')]));
        }

        $booking = null;
        $notFound = false;

        if ($request->isMethod('POST') && $request->filled(['reference_number', 'email'])) {
            $validated = $request->validate([
                'reference_number' => ['required', 'string', 'max:40'],
                'email' => ['required', 'email', 'max:160'],
            ]);

            $booking = \App\Models\Booking::where('reference_number', strtoupper(trim($validated['reference_number'])))
                ->whereRaw('LOWER(email) = ?', [strtolower(trim($validated['email']))])
                ->first();

            if (!$booking) {
                $notFound = true;
            }
        }

        $reference = $request->input('reference_number', $request->session()->get('track.reference'));

        return response()
            ->view('track', compact('booking', 'notFound', 'reference'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function submitContact(Request $request)
    {
        if ($request->filled('website')) {
            return back()->with('contact_success', true);
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        ContactEnquiry::create([
            ...$validated,
            'is_read' => false,
        ]);

        return back()->with('contact_success', true);
    }

    public function sitemap()
    {
        // Empty pages (no published chefs, menus or photos) are left out.
        $urls = collect([route('home'), route('experiences')])
            ->concat(Service::where('is_published', true)->orderBy('display_order')->pluck('slug')->map(fn ($s) => route('experiences.show', $s)));

        $chefs = Chef::where('is_published', true)->orderBy('display_order')->pluck('slug');
        if ($chefs->isNotEmpty()) {
            $urls = $urls->push(route('chefs.index'))->concat($chefs->map(fn ($s) => route('chefs.show', $s)));
        }
        if (SampleMenu::where('status', 'approved')->exists()) {
            $urls->push(route('menus.index'));
        }
        if (GalleryItem::where('is_published', true)->exists()) {
            $urls->push(route('gallery'));
        }
        $urls->push(route('about'), route('contact'), route('book'));
        if (config('olami.privacy_approved')) {
            $urls->push(route('privacy'));
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>' . e($u) . '</loc><changefreq>weekly</changefreq></url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
