@extends('layouts.app')

@section('title', 'About Olami | Olami Chef Collective')

@section('content')
<section class="py-14 px-5 sm:px-8 bg-sandstone border-b border-hairline">
    <div class="mx-auto max-w-6xl space-y-6">
        <span class="text-xs font-semibold uppercase tracking-widest text-gold">Our Story &amp; Philosophy</span>
        <h1 class="text-4xl sm:text-5xl font-bold text-obsidian">About Olami Chef Collective</h1>
        <p class="font-serif italic text-2xl sm:text-3xl text-obsidian/85 leading-relaxed max-w-4xl">
            &ldquo;Olami Chef Collective is a premium culinary staffing and private dining collective, created under the Chef Olami brand to connect clients with talented, carefully selected chefs for exceptional culinary experiences.&rdquo;
        </p>
    </div>
</section>

<section class="py-16 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-5 flex justify-center p-10 bg-sandstone rounded-3xl border border-hairline">
            <x-logo-primary variant="light" />
        </div>
        <div class="lg:col-span-7 space-y-5 text-base text-obsidian/80 leading-relaxed">
            <h2 class="text-3xl font-bold text-obsidian">Elevated Private Dining, Rooted in South African Warmth</h2>
            <p>
                Founded to bridge the gap between restaurant-calibre gastronomy and the intimacy of private spaces, Olami Chef Collective curates culinary professionals who excel both at the pass and as gracious hosts in private homes, luxury villas, and bespoke event venues.
            </p>
            <p>
                Every booking enquiry is personally reviewed by our team. Rather than automated matching, we take time to understand the nuances of your gathering—the atmosphere, dietary requirements, preferred culinary direction, and pace—before assigning a chef or culinary brigade suited to your occasion.
            </p>
            <div class="pt-3">
                <a href="{{ route('book') }}" class="inline-flex items-center px-7 py-3.5 rounded-full bg-gold text-white text-sm font-semibold hover:bg-gold-light transition-colors">
                    Book an Experience →
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
