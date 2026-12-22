@extends('layouts.app')

@section('title', 'Olami Chef Collective | Exceptional Chefs. Extraordinary Experiences.')

@section('content')
@php
    $topTwoServices = $services->slice(0, 2);
    $fourCircularServices = $services->slice(2, 4);
@endphp

<!-- 1. FRAMED FLOATING HERO SECTION -->
<section class="py-8 sm:py-14 px-4 sm:px-8" style="background: linear-gradient(135deg, #E8F4F8 0%, #F4F9FA 50%, #E3F0F4 100%);">
    <div class="mx-auto max-w-6xl bg-white/90 backdrop-blur-md rounded-3xl shadow-xl border border-white p-6 sm:p-12 lg:p-14">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <!-- Left Content -->
            <div class="lg:col-span-7 space-y-5 text-center lg:text-left">
                <span class="inline-block text-xs font-semibold uppercase tracking-widest text-gold">
                    {{ $homepage['hero_eyebrow'] ?? 'South Africa · Luxury Culinary Collective' }}
                </span>
                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-bold tracking-tight leading-[1.08] text-obsidian">
                    {{ $homepage['hero_headline'] ?? 'Exceptional Chefs. Extraordinary Experiences.' }}
                </h1>
                <p class="text-sm sm:text-base text-muted leading-relaxed max-w-xl mx-auto lg:mx-0">
                    {{ $homepage['hero_subheadline'] ?? '' }}
                </p>
                <div class="flex flex-wrap items-center justify-center lg:justify-start gap-3 pt-1">
                    <a href="{{ route('book') }}" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-gold text-white text-sm font-semibold shadow-md hover:bg-gold-light transition-colors">
                        Book an Experience
                    </a>
                    <a href="{{ route('chefs.index') }}" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-white border border-hairline text-obsidian text-sm font-semibold hover:border-gold hover:text-gold transition-colors">
                        Explore Our Chefs
                    </a>
                </div>

                <!-- Floating Collective Pill -->
                <div class="inline-flex items-center gap-3 sm:gap-4 bg-white rounded-2xl shadow-sm border border-hairline px-4 py-2.5 mt-2">
                    <div class="flex -space-x-2 shrink-0">
                        <div class="w-8 h-8 rounded-full bg-gold text-white border border-white flex items-center justify-center text-xs font-semibold">O</div>
                        <div class="w-8 h-8 rounded-full bg-obsidian text-white border border-white flex items-center justify-center text-xs font-semibold">C</div>
                    </div>
                    <div class="text-left text-xs">
                        <p class="font-semibold text-obsidian">Olami Chef Collective</p>
                        <p class="text-muted">Private Dining · South Africa</p>
                    </div>
                    <a href="{{ route('about') }}" class="ml-1 px-3 py-1.5 rounded-full bg-gold text-white text-[11px] font-semibold shrink-0">
                        About
                    </a>
                </div>
            </div>

            <!-- Right Circular Female Chef Portrait in Orange Halo -->
            <div class="lg:col-span-5 flex justify-center">
                <div class="relative w-60 h-60 sm:w-80 sm:h-80 rounded-full bg-gold p-3 shadow-2xl">
                    <div class="relative w-full h-full rounded-full overflow-hidden border-4 border-white bg-white">
                        <img
                            src="{{ asset('images/hero-chef.jpg') }}"
                            alt="Olami Chef Collective Executive Private Chef"
                            class="w-full h-full object-cover object-top"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. EXPERIENCE FINDER & OUR CHEFS (3-Column Cards) -->
<section class="py-16 sm:py-20 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl space-y-10 sm:space-y-12">
        <div class="text-center max-w-2xl mx-auto space-y-3">
            <h2 class="text-3xl sm:text-4xl font-bold text-obsidian">
                Top Chefs Crafting Excellence
            </h2>
            <p class="text-sm text-muted leading-relaxed">
                {{ $homepage['intro_body'] ?? '' }}
            </p>
        </div>

        <!-- Floating Pill Selector Bar -->
        <div class="max-w-xl mx-auto bg-white rounded-full shadow-lg border border-hairline p-2 pl-5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm text-muted truncate">
                <span class="w-2.5 h-2.5 rounded-full bg-gold shrink-0"></span>
                <span class="truncate">Choose your private dining or villa experience</span>
            </div>
            <a href="{{ route('book') }}" class="shrink-0 px-5 sm:px-6 py-2.5 sm:py-3 rounded-full bg-gold text-white text-xs sm:text-sm font-semibold hover:bg-gold-light transition-colors">
                Book Now
            </a>
        </div>

        @if($featuredChefs->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                @foreach($featuredChefs->take(3) as $chef)
                    <div class="rounded-2xl bg-white border border-hairline shadow-sm hover:shadow-md transition-shadow overflow-hidden flex flex-col h-full">
                        <div class="aspect-[4/3] relative bg-olive">
                            <img
                                src="{{ $chef->photo_url ?: asset('images/hero-chef.jpg') }}"
                                alt="{{ $chef->name }}"
                                class="w-full h-full object-cover"
                            />
                        </div>
                        <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                            <div>
                                <h3 class="text-lg font-bold text-obsidian">{{ $chef->name }}</h3>
                                <p class="text-xs font-medium text-gold mb-2">{{ $chef->title }}</p>
                                <p class="text-sm text-muted line-clamp-2">{{ $chef->bio }}</p>
                            </div>
                            <div class="flex items-center justify-between pt-3 border-t border-hairline">
                                <span class="text-xs text-muted">{{ $chef->experience_years }}+ yrs exp</span>
                                <a href="{{ route('chefs.show', $chef->slug) }}" class="px-4 py-1.5 rounded-full bg-gold text-white text-xs font-semibold hover:bg-gold-light transition-colors">
                                    View Profile
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                @foreach([
                    ['title' => 'Private Dining Chefs', 'desc' => 'Intimate multi-course tasting menus prepared in your private residence.', 'img' => asset('images/dining-table.jpg')],
                    ['title' => 'Villa Residency Chefs', 'desc' => 'Dedicated daily culinary care throughout your Cape Town or Winelands stay.', 'img' => asset('images/hero-chef.jpg')],
                    ['title' => 'Event Culinary Brigades', 'desc' => 'Coordinated executive chefs and pastry specialists for milestone occasions.', 'img' => asset('images/dining-table.jpg')],
                ] as $item)
                    <div class="rounded-2xl bg-white border border-hairline shadow-sm overflow-hidden flex flex-col justify-between">
                        <div class="aspect-[16/10] relative bg-olive">
                            <img src="{{ $item['img'] }}" alt="{{ $item['title'] }}" class="w-full h-full object-cover object-top" />
                        </div>
                        <div class="p-6 space-y-4">
                            <div>
                                <h3 class="text-lg font-bold text-obsidian mb-1.5">{{ $item['title'] }}</h3>
                                <p class="text-sm text-muted leading-relaxed">{{ $item['desc'] }}</p>
                            </div>
                            <a href="{{ route('book') }}" class="inline-flex items-center justify-center px-5 py-2 rounded-full bg-gold text-white text-xs font-semibold hover:bg-gold-light transition-colors">
                                Request Chef
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

<!-- 3. SIGNATURE CULINARY EXPERIENCES -->
<section class="py-16 sm:py-20 px-5 sm:px-8 bg-sandstone border-y border-hairline">
    <div class="mx-auto max-w-6xl space-y-12">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <h2 class="text-3xl sm:text-4xl font-bold text-obsidian">
                Signature Culinary Experiences
            </h2>
            <p class="text-sm text-muted">
                Bespoke gastronomy tailored to your setting, occasion, and guests.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-7">
            @foreach($topTwoServices as $idx => $service)
                <div class="rounded-2xl bg-white border border-hairline shadow-sm p-6 sm:p-7 flex flex-col sm:flex-row items-center justify-between gap-6">
                    <div class="flex-1 text-center sm:text-left space-y-2.5">
                        <h3 class="text-xl font-bold text-obsidian">{{ $service->title }}</h3>
                        <p class="text-sm text-muted line-clamp-2">{{ $service->description }}</p>
                        <div class="pt-1">
                            <a href="{{ route('book', ['service' => $service->slug]) }}" class="inline-block px-5 py-2 rounded-full bg-gold text-white text-xs font-semibold hover:bg-gold-light transition-colors">
                                Request Experience
                            </a>
                        </div>
                    </div>
                    <div class="w-32 h-32 shrink-0 overflow-hidden relative">
                        <img
                            src="{{ $service->image_url ?: asset('images/dish-' . ($idx + 1) . '.png') }}"
                            alt="{{ $service->title }}"
                            class="w-full h-full object-contain"
                        />
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($fourCircularServices as $idx => $service)
                @php $dishNum = (($idx + 2) % 5) + 1; @endphp
                <div class="rounded-2xl bg-white border border-hairline shadow-sm p-6 text-center flex flex-col items-center justify-between space-y-4 h-full">
                    <div class="w-32 h-32 relative overflow-hidden">
                        <img
                            src="{{ $service->image_url ?: asset('images/dish-' . $dishNum . '.png') }}"
                            alt="{{ $service->title }}"
                            class="w-full h-full object-contain"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <h3 class="text-base font-bold text-obsidian">{{ $service->title }}</h3>
                        <p class="text-xs text-muted line-clamp-2">{{ $service->subtitle }}</p>
                    </div>
                    <a href="{{ route('book', ['service' => $service->slug]) }}" class="px-5 py-2 rounded-full bg-gold text-white text-xs font-semibold hover:bg-gold-light transition-colors">
                        Book Now
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- 4. ALL 8 CURATED SERVICES -->
<section class="py-16 sm:py-20 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl space-y-12">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <h2 class="text-3xl sm:text-4xl font-bold text-obsidian">
                Our Curated Services
            </h2>
            <p class="text-sm text-muted">
                From intimate private tables to full culinary brigades across South Africa.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($services as $idx => $service)
                @php $dishNum = ($idx % 5) + 1; @endphp
                <div class="rounded-2xl bg-white border border-hairline shadow-sm hover:shadow-md transition-shadow p-5 flex items-center justify-between gap-5">
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <h3 class="text-base font-bold text-obsidian truncate">{{ $service->title }}</h3>
                        <p class="text-xs text-muted line-clamp-2">{{ $service->description }}</p>
                        <div class="flex items-center gap-3 pt-1">
                            <a href="{{ route('book', ['service' => $service->slug]) }}" class="px-4 py-1.5 rounded-full bg-gold text-white text-[11px] font-semibold hover:bg-gold-light transition-colors">
                                Book Now
                            </a>
                            <a href="{{ route('experiences') }}#{{ $service->slug }}" class="text-xs font-medium text-obsidian/70 hover:text-gold">
                                Details →
                            </a>
                        </div>
                    </div>
                    <div class="w-24 h-24 shrink-0 relative overflow-hidden">
                        <img
                            src="{{ $service->image_url ?: asset('images/dish-' . $dishNum . '.png') }}"
                            alt="{{ $service->title }}"
                            class="w-full h-full object-contain"
                        />
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- 5. WHY CHOOSE OLAMI -->
<section class="py-16 sm:py-20 px-5 sm:px-8 bg-sandstone border-t border-hairline">
    <div class="mx-auto max-w-6xl space-y-10">
        <div class="max-w-xl space-y-4">
            <h2 class="text-3xl sm:text-4xl font-bold text-obsidian">
                Excellence in Every Course
            </h2>
            <p class="text-sm text-muted leading-relaxed">
                Every Olami engagement is personally reviewed by our leadership, ensuring meticulous sourcing, poised service, and unforgettable dining.
            </p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('book') }}" class="px-6 py-2.5 rounded-full bg-gold text-white text-xs font-semibold hover:bg-gold-light transition-colors">
                    Book an Experience
                </a>
                <a href="{{ route('about') }}" class="px-6 py-2.5 rounded-full bg-white border border-hairline text-obsidian text-xs font-semibold hover:border-gold transition-colors">
                    Our Standards
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="h-full rounded-2xl bg-gold text-white overflow-hidden flex flex-col justify-between shadow-md">
                <div class="aspect-[16/9] relative bg-white/10">
                    <img src="{{ asset('images/hero-chef.jpg') }}" alt="Vetted Olami Private Chefs" class="w-full h-full object-cover object-top" />
                </div>
                <div class="p-6 flex-1 flex flex-col justify-between space-y-5">
                    <div class="space-y-2">
                        <h3 class="text-xl font-bold">Vetted Culinary Talent &amp; Discretion</h3>
                        <p class="text-sm text-white/90 leading-relaxed">
                            Hand-selected chefs experienced in private estates, luxury villas, and executive dining.
                        </p>
                    </div>
                    <a href="{{ route('chefs.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white text-gold text-xs font-semibold w-fit">
                        Explore Chefs →
                    </a>
                </div>
            </div>

            <div class="h-full rounded-2xl bg-gold text-white overflow-hidden flex flex-col justify-between shadow-md">
                <div class="aspect-[16/9] relative bg-white flex items-center justify-center p-3">
                    <img src="{{ asset('images/dish-1.png') }}" alt="Bespoke Culinary Creations" class="h-full w-auto object-contain" />
                </div>
                <div class="p-6 flex-1 flex flex-col justify-between space-y-5">
                    <div class="space-y-2">
                        <h3 class="text-xl font-bold">From Our Kitchen to Your Table</h3>
                        <p class="text-sm text-white/90 leading-relaxed">
                            Custom menus, seasonal South African ingredients, and effortless post-service care.
                        </p>
                    </div>
                    <a href="{{ route('experiences') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white text-gold text-xs font-semibold w-fit">
                        View Services →
                    </a>
                </div>
            </div>

            <div class="h-full rounded-2xl bg-white border border-hairline overflow-hidden flex flex-col justify-between shadow-sm">
                <div class="aspect-[16/9] relative">
                    <img src="{{ asset('images/dining-table.jpg') }}" alt="Luxury private dining table in South Africa" class="w-full h-full object-cover" />
                </div>
                <div class="p-6 flex-1 flex flex-col justify-between space-y-3">
                    <div class="space-y-2">
                        <span class="text-gold text-xs font-semibold uppercase tracking-wider">Owner Reviewed</span>
                        <h3 class="text-lg font-bold text-obsidian">Personal Owner Approval</h3>
                        <p class="text-xs text-muted leading-relaxed">
                            Every booking enquiry is manually reviewed to guarantee the ideal chef and menu match.
                        </p>
                    </div>
                    <a href="{{ route('book') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-obsidian text-white text-xs font-semibold w-fit hover:bg-gold transition-colors">
                        Book Now →
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. GALLERY PREVIEW -->
@if($featuredGallery->isNotEmpty())
<section class="py-16 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl space-y-8">
        <div class="flex items-center justify-between">
            <h2 class="text-3xl font-bold text-obsidian">Editorial Gallery</h2>
            <a href="{{ route('gallery') }}" class="text-sm font-semibold text-gold hover:underline">View All →</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            @foreach($featuredGallery->take(3) as $item)
                <div class="aspect-[4/3] relative rounded-2xl overflow-hidden border border-hairline">
                    <img src="{{ $item->image_url }}" alt="{{ $item->alt_text }}" class="w-full h-full object-cover" />
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- 7. APPROVED TESTIMONIALS -->
@if($testimonials->isNotEmpty())
<section class="py-20 px-5 sm:px-8 bg-sandstone border-t border-hairline">
    <div class="mx-auto max-w-6xl space-y-12">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div class="space-y-2">
                <span class="text-xs font-semibold uppercase tracking-widest text-gold">Verified Host Reflections</span>
                <h2 class="text-3xl sm:text-4xl font-bold text-obsidian">Client Reflections</h2>
            </div>
            @if($testimonials->count() > 1)
                <div class="flex items-center gap-2">
                    <button type="button" id="testimonial-prev" aria-label="Previous testimonial" class="w-10 h-10 rounded-full bg-white border border-hairline flex items-center justify-center text-obsidian hover:border-gold hover:text-gold transition-colors cursor-pointer">
                        ←
                    </button>
                    <button type="button" id="testimonial-next" aria-label="Next testimonial" class="w-10 h-10 rounded-full bg-gold text-white flex items-center justify-center hover:bg-gold-light transition-colors cursor-pointer">
                        →
                    </button>
                </div>
            @endif
        </div>

        <div id="testimonial-track" class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($testimonials as $idx => $t)
                @php
                    $initials = collect(explode(' ', trim($t->client_name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                        ->implode('');
                    $rating = max(1, min(5, (int) ($t->rating ?? 5)));
                @endphp
                <blockquote data-testimonial-card class="{{ $idx >= 3 ? 'hidden' : '' }} rounded-3xl bg-white border border-hairline shadow-sm hover:shadow-md transition-shadow p-7 sm:p-8 flex flex-col justify-between space-y-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1 text-gold" aria-label="{{ $rating }} out of 5 stars">
                                @for($s = 1; $s <= 5; $s++)
                                    <svg class="w-4 h-4 {{ $s <= $rating ? 'fill-current' : 'text-hairline fill-current' }}" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.967a1 1 0 00.95.69h4.173c.969 0 1.371 1.24.588 1.81l-3.376 2.453a1 1 0 00-.364 1.118l1.287 3.966c.3.922-.755 1.688-1.54 1.118l-3.376-2.454a1 1 0 00-1.175 0l-3.376 2.454c-.784.57-1.838-.196-1.539-1.118l1.287-3.966a1 1 0 00-.364-1.118L2.05 9.394c-.783-.57-.38-1.81.588-1.81h4.173a1 1 0 00.95-.69l1.288-3.967z"/>
                                    </svg>
                                @endfor
                            </div>
                            <span class="font-serif text-4xl leading-none text-gold/25 select-none">&ldquo;</span>
                        </div>
                        <p class="font-serif italic text-xl text-obsidian/90 leading-relaxed">
                            &ldquo;{{ $t->quote }}&rdquo;
                        </p>
                    </div>

                    <footer class="pt-5 border-t border-hairline flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-full bg-gold text-white font-semibold text-xs flex items-center justify-center shrink-0">
                            {{ $initials ?: 'OC' }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-obsidian truncate">{{ $t->client_name }}</div>
                            @if($t->client_context)
                                <div class="text-xs text-muted truncate">{{ $t->client_context }}</div>
                            @endif
                        </div>
                    </footer>
                </blockquote>
            @endforeach
        </div>
    </div>

    @if($testimonials->count() > 3)
    <script>
        (function () {
            const cards = Array.from(document.querySelectorAll('[data-testimonial-card]'));
            const prev = document.getElementById('testimonial-prev');
            const next = document.getElementById('testimonial-next');
            if (!cards.length || !prev || !next) return;
            let offset = 0;
            const pageSize = 3;
            function render() {
                cards.forEach((card, i) => {
                    const visible = i >= offset && i < offset + pageSize;
                    card.classList.toggle('hidden', !visible);
                });
            }
            next.addEventListener('click', () => {
                offset = offset + pageSize >= cards.length ? 0 : offset + pageSize;
                render();
            });
            prev.addEventListener('click', () => {
                offset = offset - pageSize < 0 ? Math.max(0, cards.length - pageSize) : offset - pageSize;
                render();
            });
        })();
    </script>
    @endif
</section>
@endif

<!-- 8. ATMOSPHERIC BOOKING BANNER -->
<section class="py-20 px-5 sm:px-8 text-white relative overflow-hidden bg-obsidian">
    <img src="{{ asset('images/dining-table.jpg') }}" alt="Olami Chef Collective Private Dining" class="absolute inset-0 w-full h-full object-cover opacity-35" />
    <div class="mx-auto max-w-4xl text-center space-y-6 relative z-10">
        <h2 class="text-3xl sm:text-4xl font-bold">
            {{ $homepage['final_cta_title'] ?? 'Begin Your Culinary Enquiry' }}
        </h2>
        <p class="text-sm sm:text-base text-white/85 max-w-2xl mx-auto">
            {{ $homepage['final_cta_body'] ?? '' }}
        </p>
        <div class="max-w-lg mx-auto bg-white rounded-full p-2 pl-5 flex items-center justify-between gap-3 shadow-xl">
            <span class="text-xs sm:text-sm text-muted truncate">Ready to plan your private dining experience?</span>
            <a href="{{ route('book') }}" class="shrink-0 px-5 sm:px-6 py-2.5 rounded-full bg-gold text-white text-xs sm:text-sm font-semibold hover:bg-gold-light transition-colors">
                Book Now
            </a>
        </div>
    </div>
</section>
@endsection
