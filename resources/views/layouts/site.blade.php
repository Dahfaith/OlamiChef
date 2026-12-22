{{--
    Base layout for every public page.
--}}
@php
    $contactInfo = \App\Support\Content::contactInfo();
    $pageTitle = trim($__env->yieldContent('title')) ?: 'Olami Chef Collective';
@endphp
<!DOCTYPE html>
<html lang="en-ZA">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="@yield('meta_description', 'Private chefs, villa dining and culinary staffing across South Africa.')">
    <meta name="theme-color" content="#F0A63A">
    @stack('head')
    @if (\App\Support\Content::previewing())
        <meta name="robots" content="noindex, nofollow">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    @if (\App\Support\Content::previewing())
        <p class="bg-saffron px-4 py-3 text-center text-sm font-semibold text-aubergine" role="status">
            Admin preview: drafts are shown and marked. Visitors don’t see them.
            <a href="{{ request()->fullUrlWithoutQuery(['preview']) }}" class="link ml-2">See the live page</a>
        </p>
    @endif
    <x-site.header />

    <main id="main" class="flex-1" tabindex="-1">
        @yield('content')
    </main>

    @unless ($__env->hasSection('no_footer'))
        <x-site.footer />
    @endunless

    @unless ($__env->hasSection('no_whatsapp'))
        <x-ui.whatsapp-button :number="$contactInfo['whatsapp_number'] ?? null" :page="$__env->yieldContent('whatsapp_page', $pageTitle)" />
    @endunless
</body>
</html>
