{{--
    Admin layout. Phones: a top bar with a Menu button (works without
    JavaScript, <details>). Desktop: a fixed sidebar.
--}}
@php
    $newCount = \App\Models\Booking::where('status', 'new')->count();
    $unread = \App\Models\ContactEnquiry::where('is_read', false)->count();
    $admin = request()->attributes->get('adminUser');
    $nav = [
        ['admin.dashboard', 'admin.dashboard', 'Overview', null],
        ['admin.bookings.index', 'admin.bookings.*', 'Bookings', $newCount ? "{$newCount} new" : null],
        ['admin.enquiries.index', 'admin.enquiries.*', 'Messages', $unread ? "{$unread} unread" : null],
        ['admin.dishes.index', 'admin.dishes.*', 'Dishes', null],
        ['admin.menus.index', 'admin.menus.*', 'Sample menus', null],
        ['admin.faqs.index', 'admin.faqs.*', 'FAQs', null],
        ['admin.chefs.index', 'admin.chefs.*', 'Chefs', null],
        ['admin.gallery.index', 'admin.gallery.*', 'Gallery', null],
        ['admin.services.index', 'admin.services.*', 'Experiences', null],
        ['admin.content.index', 'admin.content.*', 'Homepage and contact', null],
        ['admin.settings.index', 'admin.settings.*', 'Settings', null],
    ];
@endphp
<!DOCTYPE html>
<html lang="en-ZA">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · Olami admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-light text-aubergine lg:flex">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-saffron focus:px-5 focus:py-3 focus:font-semibold">Skip to content</a>

    {{-- Phones and tablets --}}
    <header class="sticky top-0 z-40 bg-aubergine text-light lg:hidden">
        <details class="group">
            <summary class="flex min-h-16 cursor-pointer list-none items-center justify-between gap-4 px-4 [&::-webkit-details-marker]:hidden">
                <span class="font-display text-xl">Olami admin</span>
                <span class="inline-flex min-h-tap items-center gap-2 rounded-full border-2 border-light/40 px-4 text-sm font-semibold">
                    <span class="group-open:hidden">Menu</span><span class="hidden group-open:inline">Close</span>
                    @if ($newCount)<span class="adm-badge bg-saffron text-aubergine">{{ $newCount }} new</span>@endif
                </span>
            </summary>
            <nav aria-label="Admin" class="max-h-[calc(100vh-4rem)] overflow-y-auto border-t border-line-on-dark px-3 pb-5 pt-3">
                @include('admin.partials.nav')
            </nav>
        </details>
    </header>

    {{-- Desktop --}}
    <aside class="hidden w-72 shrink-0 flex-col bg-aubergine text-light lg:sticky lg:top-0 lg:flex lg:h-screen">
        <a href="{{ route('admin.dashboard') }}" class="flex min-h-20 items-center px-7 font-display text-2xl">Olami admin</a>
        <nav aria-label="Admin" class="flex-1 overflow-y-auto px-3 pb-6">
            @include('admin.partials.nav')
        </nav>
    </aside>

    <div class="min-w-0 flex-1">
        <main id="main" tabindex="-1" class="mx-auto w-full max-w-6xl space-y-6 px-4 py-6 sm:px-8 sm:py-10">
            @if (session('success'))
                <div class="rounded-2xl border-l-4 border-aubergine bg-white p-4 font-semibold" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl border-l-4 border-ember bg-white p-4" role="alert">
                    <p class="font-semibold">{{ count($errors->all()) === 1 ? 'One thing needs a look:' : 'A few things need a look:' }}</p>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @foreach (['anonymise', 'delete'] as $bag)
                @if ($errors->{$bag}->any())
                    <div class="rounded-2xl border-l-4 border-ember bg-white p-4" role="alert">{{ $errors->{$bag}->first() }}</div>
                @endif
            @endforeach

            @yield('content')
        </main>
    </div>
</body>
</html>
