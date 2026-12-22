{{--
    Site header with desktop navigation and the mobile menu drawer.
    The drawer is hidden (visibility) when closed, so it is out of the tab order.
    It sits outside <header> on purpose: the header's backdrop blur would
    otherwise become the containing block for the fixed drawer and squeeze it
    into the header's height.
--}}
@php
    $links = [
        ['route' => 'experiences', 'match' => 'experiences*', 'label' => 'Experiences'],
        ['route' => 'chefs.index', 'match' => 'chefs.*', 'label' => 'Chefs'],
        ['route' => 'gallery', 'match' => 'gallery', 'label' => 'Gallery'],
        ['route' => 'about', 'match' => 'about', 'label' => 'About'],
        ['route' => 'contact', 'match' => 'contact', 'label' => 'Contact'],
    ];
@endphp
<header class="sticky top-0 z-50 border-b border-line bg-light/95 backdrop-blur supports-[backdrop-filter]:bg-light/85">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[70] focus:rounded-full focus:bg-aubergine focus:px-5 focus:py-3 focus:text-light">
        Skip to content
    </a>
    <div class="container-page flex h-[4.5rem] items-center justify-between gap-6 lg:h-24">
        <a href="{{ route('home') }}" class="inline-flex min-h-tap items-center" aria-label="Olami Chef Collective home">
            <x-ui.logo class="h-9 w-auto lg:h-11" />
        </a>

        <nav aria-label="Main" class="hidden lg:block">
            <ul class="flex items-center gap-1">
                @foreach ($links as $link)
                    @php $active = request()->routeIs($link['match']); @endphp
                    <li>
                        <a href="{{ route($link['route']) }}"
                           @if ($active) aria-current="page" @endif
                           @class([
                               'inline-flex min-h-tap items-center rounded-full px-4 font-semibold transition-colors duration-250',
                               'bg-aubergine text-light' => $active,
                               'hover:bg-aubergine/10' => ! $active,
                           ])>{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-3">
            <x-ui.button :href="route('book')" size="sm" class="hidden sm:inline-flex">Plan an evening</x-ui.button>
            <button
                type="button"
                data-menu-toggle
                aria-expanded="false"
                aria-controls="site-menu"
                class="inline-flex min-h-tap items-center gap-2 rounded-full border-2 border-aubergine px-4 font-semibold lg:hidden"
            >
                <span aria-hidden="true" class="relative block h-3 w-5">
                    <span class="absolute inset-x-0 top-0 h-0.5 bg-current"></span>
                    <span class="absolute inset-x-0 bottom-0 h-0.5 bg-current"></span>
                </span>
                <span data-label>Menu</span>
            </button>
        </div>
    </div>
</header>

<div
        id="site-menu"
        data-open="false"
        class="tone-aubergine invisible fixed inset-x-0 bottom-0 top-[4.5rem] z-[60] flex -translate-y-2 flex-col justify-between overflow-y-auto overscroll-contain px-gutter pb-10 pt-6 opacity-0 transition-[opacity,transform,visibility] duration-250 ease-soft data-[open=true]:visible data-[open=true]:translate-y-0 data-[open=true]:opacity-100 lg:hidden"
    >
        <nav aria-label="Main menu">
            <ul class="divide-y divide-line-on-dark">
                @foreach ($links as $link)
                    <li>
                        <a href="{{ route($link['route']) }}"
                           @if (request()->routeIs($link['match'])) aria-current="page" @endif
                           class="flex min-h-16 items-center font-display text-4xl aria-[current=page]:text-saffron">{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <x-ui.button :href="route('book')" variant="on-dark" class="mt-10 w-full">Plan an evening</x-ui.button>
    </div>
