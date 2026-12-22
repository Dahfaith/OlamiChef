{{--
    All experiences as a numbered list. Each row keeps id="{slug}" so old
    links to /experiences#{slug} still land on the right one.
--}}
@extends('layouts.site')

@section('title', 'Experiences · Olami Chef Collective')
@section('meta_description', 'Private dining, celebrations, villa residencies, private chef placement and more, across South Africa.')
@section('whatsapp_page', 'the experiences page')

@section('content')
    <x-ui.page-header tone="blush" title="Experiences" />

    <x-ui.section tone="light" labelledby="experience-list-title" class="pt-0 sm:pt-0">
        <h2 id="experience-list-title" class="sr-only">All experiences</h2>
        <ol class="border-b-2 border-aubergine">
            @foreach ($services as $i => $service)
                <li id="{{ $service->slug }}" class="group relative scroll-mt-28 border-t-2 border-aubergine">
                    <div class="grid gap-x-10 gap-y-3 py-8 sm:grid-cols-[4rem_minmax(0,1fr)_auto] sm:items-center lg:py-10">
                        <span aria-hidden="true" class="font-display text-2xl text-ember">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3 class="text-display-sm lg:text-display-md">
                                <a href="{{ route('experiences.show', $service->slug) }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $service->title }}</a>
                            </h3>
                            @if ($service->subtitle)
                                <p class="mt-3 max-w-2xl text-lead text-muted">{{ $service->subtitle }}</p>
                            @endif
                        </div>
                        <span aria-hidden="true" class="hidden h-14 w-14 items-center justify-center rounded-full border-2 border-aubergine transition-colors duration-250 group-hover:bg-aubergine group-hover:text-light sm:inline-flex">
                            <svg class="h-6 w-6" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 10h12m-5-5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                    </div>
                    <span aria-hidden="true" class="pointer-events-none absolute inset-0 hidden outline outline-[3px] outline-offset-4 outline-aubergine group-has-[:focus-visible]:block"></span>
                </li>
            @endforeach
        </ol>
    </x-ui.section>

    <x-ui.enquiry-band />
@endsection
