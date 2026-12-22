{{--
    Top of an inner page: big title, optional line, one action, and an
    optional arched photo on the right.
    <x-ui.page-header tone="blush" title="Experiences">
        <x-slot:intro>One line.</x-slot:intro>
        <x-slot:action><x-ui.button href="/book">Plan an evening</x-ui.button></x-slot:action>
    </x-ui.page-header>
--}}
@props([
    'tone' => 'saffron',
    'title',
    'id' => 'page-title',
    'intro' => null,
    'action' => null,
    'photo' => null,
    'src' => null,
    'alt' => null,
    'size' => 'xl',
    'back' => null,      // ['href' => ..., 'label' => ...]
])
@php
    $hasMedia = filled($photo) || filled($src);
@endphp
<section {{ $attributes->class("tone-{$tone}") }} aria-labelledby="{{ $id }}">
    <div @class([
        'container-page grid gap-10 pb-section pt-10 lg:pt-16',
        'lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] lg:items-end lg:gap-16' => $hasMedia,
    ])>
        <div>
            @if ($back)
                <a href="{{ $back['href'] }}" class="link mb-8 inline-flex min-h-tap items-center gap-2">
                    <span aria-hidden="true">&larr;</span> {{ $back['label'] }}
                </a>
            @endif
            <h1 id="{{ $id }}" @class([
                'break-words',
                'text-display-xl' => $size === 'xl',
                'text-display-lg' => $size === 'lg',
            ])>{{ $title }}</h1>
            @if ($intro && trim($intro) !== '')
                <div class="mt-8 max-w-prose text-lead">{{ $intro }}</div>
            @endif
            @if ($action)
                <div class="mt-10">{{ $action }}</div>
            @endif
        </div>
        @if ($hasMedia)
            <x-ui.arch-image
                :photo="$photo"
                :src="$src"
                :alt="$alt"
                ratio="4/5"
                eager
                sizes="(min-width: 1024px) 22rem, 80vw"
                class="w-full max-w-[18rem] justify-self-end lg:max-w-[22rem]"
            />
        @endif
    </div>
</section>
