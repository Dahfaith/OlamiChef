{{--
    Sample menus. Only approved menus show in production; with none the page
    is left out of menus and the sitemap (noindex) and offers an enquiry.
--}}
@extends('layouts.site')

@section('title', 'Sample menus · Olami Chef Collective')
@section('meta_description', 'Sample menus from Olami Chef Collective. Every menu is shaped with you.')
@section('whatsapp_page', 'the sample menus page')

@if ($menus->isEmpty())
    @push('head')<meta name="robots" content="noindex">@endpush
@endif

@section('content')
    <x-ui.page-header tone="saffron" title="Sample menus" size="lg" />

    <x-ui.section tone="light" labelledby="menu-list-title">
        @if ($menus->isNotEmpty())
            <h2 id="menu-list-title" class="sr-only">Menus</h2>
            <div class="grid gap-8 md:grid-cols-2">
                @foreach ($menus as $menu)
                    <x-ui.menu-card :menu="$menu" />
                @endforeach
            </div>
        @elseif ($drafts)
            <h2 id="menu-list-title" class="sr-only">Menus</h2>
            <div class="grid gap-8 md:grid-cols-2">
                <x-ui.menu-card placeholder />
                <x-ui.menu-card placeholder />
            </div>
        @else
            <x-ui.empty-state id="menu-list-title" title="Sample menus are on their way">
                <p>Tell us about your evening and we’ll suggest a menu for you to shape.</p>
            </x-ui.empty-state>
        @endif
    </x-ui.section>

    @if ($menus->isNotEmpty() || $drafts)
        <x-ui.enquiry-band />
    @endif
@endsection
