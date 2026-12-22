@extends('layouts.app')

@section('title', $chef->name . ' | Olami Chef Collective')

@section('content')
<section class="py-12 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl space-y-8">
        <a href="{{ route('chefs.index') }}" class="inline-flex items-center text-xs font-semibold uppercase tracking-wider text-muted hover:text-gold">
            ← Back to Our Chefs
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5">
                <div class="aspect-[4/5] rounded-3xl overflow-hidden border border-hairline bg-sandstone">
                    <img src="{{ $chef->photo_url ?: asset('images/hero-chef.jpg') }}" alt="{{ $chef->name }}" class="w-full h-full object-cover object-top" />
                </div>
            </div>

            <div class="lg:col-span-7 space-y-6">
                <div class="border-b border-hairline pb-5">
                    <p class="text-xs font-semibold uppercase tracking-widest text-gold mb-2">{{ $chef->title }} · {{ $chef->experience_years }}+ Years Experience</p>
                    <h1 class="text-4xl sm:text-5xl font-bold text-obsidian">{{ $chef->name }}</h1>
                </div>

                <div class="space-y-2">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-muted">Biography</h2>
                    <p class="text-base text-obsidian/85 leading-relaxed whitespace-pre-line">{{ $chef->bio }}</p>
                </div>

                @if($chef->background)
                    <div class="space-y-2">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-muted">Professional Background</h2>
                        <p class="text-sm text-obsidian/80 leading-relaxed whitespace-pre-line">{{ $chef->background }}</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    @if(!empty($chef->specialties))
                        <div class="rounded-2xl bg-sandstone border border-hairline p-5">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-gold mb-3">Specialties</h3>
                            <ul class="space-y-1.5 text-sm">
                                @foreach($chef->specialties as $item)
                                    <li>· {{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if(!empty($chef->cuisine_expertise))
                        <div class="rounded-2xl bg-sandstone border border-hairline p-5">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-gold mb-3">Cuisine Expertise</h3>
                            <ul class="space-y-1.5 text-sm">
                                @foreach($chef->cuisine_expertise as $item)
                                    <li>· {{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="pt-2">
                    <a href="{{ route('book', ['chef' => $chef->id]) }}" class="inline-flex items-center px-8 py-4 rounded-full bg-gold text-white text-sm font-semibold hover:bg-gold-light transition-colors">
                        Request {{ $chef->name }} →
                    </a>
                    <p class="text-xs text-muted mt-2">All chef requests are subject to availability verification and owner approval.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
