{{--
    New base layout for the redesign. Pages move onto it one by one;
    layouts.app (Tailwind CDN) stays until every page has moved.
--}}
@php
    $contactInfo = \App\Models\SiteSetting::getValue('contact_info', []);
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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <x-site.header />

    <main id="main" class="flex-1" tabindex="-1">
        @yield('content')
    </main>

    @unless ($__env->hasSection('no_footer'))
        <x-site.footer />
    @endunless

    <x-ui.whatsapp-button :number="$contactInfo['whatsapp_number'] ?? null" :page="$__env->yieldContent('whatsapp_page', $pageTitle)" :compact="$__env->hasSection('has_hero')" />
</body>
</html>
