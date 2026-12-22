@extends('layouts.app')

@section('title', 'Our Chefs | Olami Chef Collective')

@section('content')
<section class="py-14 px-5 sm:px-8 bg-sandstone border-b border-hairline">
    <div class="mx-auto max-w-6xl space-y-4">
        <span class="text-xs font-semibold uppercase tracking-widest text-gold">Culinary Talent</span>
        <h1 class="text-4xl sm:text-5xl font-bold text-obsidian">Our Chefs</h1>
        <p class="text-base text-muted max-w-3xl leading-relaxed">
            Every chef in the Olami Collective is selected for technical mastery, seasonal creativity, and poised private hospitality.
        </p>
    </div>
</section>

<section class="py-14 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl space-y-10">
        @if($cuisines->isNotEmpty())
            <div class="flex flex-wrap gap-2 pb-6 border-b border-hairline">
                <a href="{{ route('chefs.index') }}" class="px-4 py-2 rounded-full text-xs font-semibold border {{ $selectedCuisine === 'All' ? 'bg-gold text-white border-gold' : 'border-hairline text-obsidian' }}">All</a>
                @foreach($cuisines as $cuisine)
                    <a href="{{ route('chefs.index', ['cuisine' => $cuisine]) }}" class="px-4 py-2 rounded-full text-xs font-semibold border {{ $selectedCuisine === $cuisine ? 'bg-gold text-white border-gold' : 'border-hairline text-obsidian' }}">
                        {{ $cuisine }}
                    </a>
                @endforeach
            </div>
        @endif

        @if($chefs->isEmpty())
            <div class="rounded-3xl border border-hairline bg-sandstone p-10 sm:p-14 text-center max-w-3xl mx-auto space-y-5">
                <h2 class="text-2xl sm:text-3xl font-bold text-obsidian">Private Chef Placement by Concierge Brief</h2>
                <p class="text-sm sm:text-base text-muted leading-relaxed">
                    Our chef roster is curated privately to preserve client and chef discretion. Share your culinary preferences, event date, and location, and our concierge will present tailored chef recommendations for your approval.
                </p>
                <a href="{{ route('book') }}" class="inline-flex items-center px-7 py-3.5 rounded-full bg-gold text-white text-sm font-semibold hover:bg-gold-light transition-colors">
                    Request a Chef Match →
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                @foreach($chefs as $chef)
                    <div class="rounded-2xl border border-hairline bg-white shadow-sm overflow-hidden flex flex-col">
                        <div class="aspect-[4/3] relative bg-olive">
                            <img src="{{ $chef->photo_url ?: asset('images/hero-chef.jpg') }}" alt="{{ $chef->name }}" class="w-full h-full object-cover object-top" />
                        </div>
                        <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                            <div>
                                <p class="text-xs font-semibold text-gold mb-1">{{ $chef->title }} · {{ $chef->experience_years }}+ yrs</p>
                                <h2 class="text-2xl font-bold text-obsidian mb-2">{{ $chef->name }}</h2>
                                <p class="text-sm text-muted line-clamp-3">{{ $chef->bio }}</p>
                            </div>
                            <a href="{{ route('chefs.show', $chef->slug) }}" class="inline-flex items-center justify-center px-5 py-2 rounded-full bg-gold text-white text-xs font-semibold w-fit">
                                View Profile →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
