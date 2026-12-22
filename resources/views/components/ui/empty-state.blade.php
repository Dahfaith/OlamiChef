{{--
    Helpful page body for a section with nothing published yet (Chefs,
    Gallery, Sample menus). The page stays out of menus and the sitemap; a
    visitor who arrives directly still gets a way to make an enquiry.
--}}
@props([
    'title',
    'id' => null,
    'action' => null,
    'href' => null,
])
<div {{ $attributes->class('max-w-3xl') }}>
    <h2 @if ($id) id="{{ $id }}" @endif class="text-display-md">{{ $title }}</h2>
    <div class="mt-6 space-y-4 text-lead">{{ $slot }}</div>
    <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4">
        <x-ui.button :href="$href ?? route('book')">{{ $action ?? 'Plan an evening' }}</x-ui.button>
        <a href="{{ route('experiences') }}" class="link inline-flex min-h-tap items-center">See the experiences</a>
    </div>
</div>
