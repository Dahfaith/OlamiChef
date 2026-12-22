{{--
    Gallery of real events only (never stock photos). With nothing published
    the page is left out of menus and the sitemap (noindex) and offers an
    enquiry. ?category= filters still work.
--}}
@extends('layouts.site')

@section('title', 'Gallery · Olami Chef Collective')
@section('meta_description', 'Photos from Olami Chef Collective evenings.')
@section('whatsapp_page', 'the gallery')

@unless ($hasPhotos)
    @push('head')<meta name="robots" content="noindex">@endpush
@endunless

@section('content')
    <x-ui.page-header tone="blush" title="Gallery" />

    <x-ui.section tone="light" labelledby="gallery-title">
        @if ($hasPhotos)
            <h2 id="gallery-title" class="sr-only">Photos</h2>
            @if ($categories->count() > 1)
                <nav aria-label="Filter photos" class="mb-12 flex flex-wrap gap-3">
                    <a href="{{ route('gallery') }}" class="pill" @if ($selectedCategory === 'all') aria-current="page" @endif>All</a>
                    @foreach ($categories as $key => $label)
                        <a href="{{ route('gallery', ['category' => $key]) }}" class="pill" @if ($selectedCategory === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
            @if ($items->isEmpty())
                <p class="text-lead">No photos in this category yet. <a href="{{ route('gallery') }}" class="link">See all photos</a>.</p>
            @else
                <ul class="columns-1 gap-6 sm:columns-2 lg:columns-3">
                    @foreach ($items as $item)
                        <li class="mb-6 break-inside-avoid">
                            <figure>
                                <img src="{{ $item->image_url }}" alt="{{ $item->alt_text }}" loading="lazy" decoding="async"
                                     @class(['w-full object-cover', 'rounded-arch' => $loop->index % 3 === 0])>
                                @if (filled($item->caption) || filled($item->title))
                                    <figcaption class="mt-3 text-sm text-muted">{{ $item->caption ?: $item->title }}</figcaption>
                                @endif
                            </figure>
                        </li>
                    @endforeach
                </ul>
            @endif
        @elseif ($drafts)
            <h2 id="gallery-title" class="sr-only">Photos</h2>
            <ul class="columns-1 gap-6 sm:columns-2 lg:columns-3">
                @foreach (['4/5', '1/1', '3/4', '1/1', '4/5', '3/4'] as $i => $ratio)
                    <li class="mb-6 break-inside-avoid">
                        <x-ui.placeholder label="Photo from a real Olami event" style="aspect-ratio: {{ $ratio }}" :class="$i % 3 === 0 ? 'rounded-arch' : ''" />
                    </li>
                @endforeach
            </ul>
        @else
            <x-ui.empty-state id="gallery-title" title="Photos from our evenings are on their way">
                <p>Tell us about your evening and we’ll show you what’s possible.</p>
            </x-ui.empty-state>
        @endif
    </x-ui.section>

    @if ($hasPhotos || $drafts)
        <x-ui.enquiry-band />
    @endif
@endsection
