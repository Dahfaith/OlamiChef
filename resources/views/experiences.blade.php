@extends('layouts.app')

@section('title', 'Experiences & Services | Olami Chef Collective')

@section('content')
<section class="py-14 px-5 sm:px-8 bg-sandstone border-b border-hairline">
    <div class="mx-auto max-w-6xl space-y-4">
        <span class="text-xs font-semibold uppercase tracking-widest text-gold">Bespoke Culinary Offerings</span>
        <h1 class="text-4xl sm:text-5xl font-bold text-obsidian">Experiences &amp; Services</h1>
        <p class="text-base text-muted max-w-3xl leading-relaxed">
            From intimate candlelit tasting menus to multi-day luxury villa residencies and coordinated culinary brigades, each Olami service is tailored to your table.
        </p>
    </div>
</section>

<section class="py-12 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl divide-y divide-hairline">
        @foreach($services as $idx => $service)
            <article id="{{ $service->slug }}" class="py-12 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <span class="font-mono text-xs font-semibold text-gold">{{ str_pad($idx + 1, 2, '0', STR_PAD_LEFT) }} · {{ $service->subtitle }}</span>
                    <h2 class="text-3xl font-bold text-obsidian">{{ $service->title }}</h2>
                    <p class="text-base text-obsidian/80 leading-relaxed">{{ $service->description }}</p>

                    @if(!empty($service->highlights))
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 text-sm text-obsidian/75">
                            @foreach($service->highlights as $highlight)
                                <li class="flex items-start gap-2">
                                    <span class="text-gold font-bold">✓</span>
                                    <span>{{ $highlight }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="pt-3">
                        <a href="{{ route('book', ['service' => $service->slug]) }}" class="inline-flex items-center px-6 py-3 rounded-full bg-gold text-white text-xs font-semibold hover:bg-gold-light transition-colors">
                            Book {{ $service->title }} →
                        </a>
                    </div>
                </div>
                <div class="lg:col-span-5">
                    <div class="aspect-[4/3] rounded-2xl overflow-hidden border border-hairline bg-sandstone">
                        <img
                            src="{{ $service->image_url ?: ($idx % 2 === 0 ? asset('images/dining-table.jpg') : asset('images/hero-chef.jpg')) }}"
                            alt="{{ $service->title }}"
                            class="w-full h-full object-cover object-top"
                        />
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endsection
