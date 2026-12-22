{{--
    About. The statement is the existing intro copy (admin: Content). The
    story and steps are the homepage copy. Nothing here is invented: the
    story section is hidden in production until its text is supplied.
--}}
@extends('layouts.site')

@php
    $paragraphs = fn ($text) => array_filter(preg_split('/\R{2,}/', trim((string) $text)));
@endphp

@section('title', 'About · Olami Chef Collective')
@section('meta_description', \Illuminate\Support\Str::limit($statement ?: 'About Olami Chef Collective.', 155))
@section('whatsapp_page', 'the about page')

@section('content')
    <x-ui.page-header tone="aubergine" title="About" />

    @if ($statement !== '')
        <x-ui.section tone="light" labelledby="statement-title">
            <h2 id="statement-title" class="sr-only">Who we are</h2>
            <p class="max-w-5xl font-display text-display-md leading-tight lg:text-display-lg lg:leading-[1.05]">{{ $statement }}</p>
        </x-ui.section>
    @endif

    @if ($story['body'] !== '' || $drafts)
        <x-ui.section tone="blush" labelledby="about-story-title">
            <div @class(['grid gap-12 lg:items-start lg:gap-20', 'lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]' => $drafts])>
                @if ($drafts)
                    <x-ui.placeholder label="Portrait of Chef Olami (supplied by you)" class="aspect-[4/5] w-full max-w-[22rem] rounded-arch" />
                @endif
                <div>
                    <h2 id="about-story-title" class="break-words text-display-md">
                        {{ $story['title'] ?: ($drafts ? '[PLACEHOLDER] Heading for Chef Olami’s story' : 'Chef Olami') }}
                    </h2>
                    <div class="mt-8 max-w-prose space-y-5 text-lead">
                        @if ($story['body'] !== '')
                            @foreach ($paragraphs($story['body']) as $para)
                                <p>{{ $para }}</p>
                            @endforeach
                        @else
                            <p class="break-words">[PLACEHOLDER] Chef Olami’s story in two or three short paragraphs. To be supplied by you.</p>
                        @endif
                    </div>
                    @if ($chefCount > 0)
                        <a href="{{ route('chefs.index') }}" class="link mt-10 inline-flex min-h-tap items-center">Meet the chefs</a>
                    @endif
                </div>
            </div>
        </x-ui.section>
    @endif

    @if ($steps->isNotEmpty())
        <x-ui.section tone="saffron" labelledby="about-steps-title">
            <h2 id="about-steps-title" class="text-display-md">How we work</h2>
            <ol class="mt-14 grid gap-12 md:grid-cols-3 md:gap-10">
                @foreach ($steps as $i => $step)
                    <li class="border-t-2 border-aubergine pt-8">
                        <span aria-hidden="true" class="block font-display text-display-md">{{ $i + 1 }}</span>
                        <h3 class="mt-6 text-display-sm"><span class="sr-only">Step {{ $i + 1 }}: </span>{{ $step['title'] }}</h3>
                        <p class="mt-4 max-w-sm text-lead">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </x-ui.section>
    @endif

    <x-ui.enquiry-band />
@endsection
