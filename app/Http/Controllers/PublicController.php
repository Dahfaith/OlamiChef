<?php

namespace App\Http\Controllers;

use App\Models\Chef;
use App\Models\ContactEnquiry;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        $homepage = SiteSetting::getValue('homepage_content');
        $services = Service::where('is_published', true)->orderBy('display_order')->get();
        $featuredChefs = Chef::where('is_published', true)
            ->where('is_featured', true)
            ->orderBy('display_order')
            ->get();
        $featuredGallery = GalleryItem::where('is_published', true)
            ->where('is_featured', true)
            ->orderBy('display_order')
            ->get();
        $testimonials = Testimonial::where('is_approved', true)->latest()->get();

        return view('home', compact(
            'homepage',
            'services',
            'featuredChefs',
            'featuredGallery',
            'testimonials'
        ));
    }

    public function about()
    {
        return view('about');
    }

    public function experiences()
    {
        $services = Service::where('is_published', true)->orderBy('display_order')->get();
        return view('experiences', compact('services'));
    }

    public function chefs(Request $request)
    {
        $allChefs = Chef::where('is_published', true)->orderBy('display_order')->get();
        $cuisines = $allChefs
            ->flatMap(fn ($c) => $c->cuisine_expertise ?? [])
            ->unique()
            ->sort()
            ->values();

        $selectedCuisine = $request->query('cuisine', 'All');
        $chefs = $selectedCuisine === 'All'
            ? $allChefs
            : $allChefs->filter(fn ($c) => in_array($selectedCuisine, $c->cuisine_expertise ?? []));

        return view('chefs.index', compact('chefs', 'cuisines', 'selectedCuisine'));
    }

    public function chefShow(string $slug)
    {
        $chef = Chef::where('slug', $slug)->where('is_published', true)->firstOrFail();
        return view('chefs.show', compact('chef'));
    }

    public function gallery(Request $request)
    {
        $selectedCategory = $request->query('category', 'all');
        $query = GalleryItem::where('is_published', true)->orderBy('display_order');

        if ($selectedCategory !== 'all') {
            $query->where('category', $selectedCategory);
        }

        $items = $query->get();
        $categories = GalleryItem::CATEGORIES;

        return view('gallery', compact('items', 'categories', 'selectedCategory'));
    }

    public function contact()
    {
        $contactInfo = SiteSetting::getValue('contact_info');
        return view('contact', compact('contactInfo'));
    }

    public function trackBooking(Request $request)
    {
        $booking = null;
        $notFound = false;

        if ($request->filled(['reference_number', 'email'])) {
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

        return view('track', compact('booking', 'notFound'));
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
        $urls = [
            url('/'),
            url('/about'),
            url('/experiences'),
            url('/chefs'),
            url('/gallery'),
            url('/book'),
            url('/contact'),
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>' . e($u) . '</loc><changefreq>weekly</changefreq></url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
