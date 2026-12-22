{{--
    A sample menu, set like a printed menu card.
    <x-ui.menu-card :menu="$menu" />        a sample menu from the database
    <x-ui.menu-card placeholder />           labelled stand-in (drafts only)
--}}
@props([
    'menu' => null,
    'placeholder' => false,
])
@php
    $courses = collect($menu?->courses ?? [])->filter(fn ($c) => filled($c['dish'] ?? null))->values();
@endphp
<article {{ $attributes->class('tone-white flex flex-col border-2 border-aubergine p-8 text-center sm:p-12') }}>
    @if ($menu)
        <h3 class="text-display-sm">{{ $menu->title }} @if ($menu->isDraft())<x-ui.draft-badge />@endif</h3>
        @if ($menu->service || $menu->chef)
            <p class="mt-3 text-muted">
                {{ collect([$menu->service?->title, $menu->chef ? 'by ' . $menu->chef->name : null])->filter()->join(' · ') }}
            </p>
        @endif
        <ol class="mx-auto mt-10 max-w-md space-y-7">
            @foreach ($courses as $course)
                <li>
                    @if (filled($course['course'] ?? null))
                        <p class="text-sm font-semibold text-ember">{{ $course['course'] }}</p>
                    @endif
                    <p class="mt-1 font-display text-xl leading-snug">{{ $course['dish'] }}</p>
                    @if (filled($course['note'] ?? null))
                        <p class="mt-1 text-sm text-muted">{{ $course['note'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
        @if (filled($menu->notes))
            <p class="mx-auto mt-10 max-w-md border-t border-line pt-6 text-sm text-muted">{{ $menu->notes }}</p>
        @endif
        <div class="mt-auto pt-10">
            <a href="{{ route('book', array_filter(['service' => $menu->service?->slug, 'chef' => $menu->chef?->id, 'menu' => $menu->slug])) }}" class="link inline-flex min-h-tap items-center">
                Ask about this menu<span class="sr-only">: {{ $menu->title }}</span>
            </a>
        </div>
    @else
        <p class="font-display text-display-sm">[PLACEHOLDER] Menu title</p>
        <p class="mt-3 text-muted">[PLACEHOLDER] Experience · chef</p>
        <ol class="mx-auto mt-10 max-w-md space-y-7">
            @foreach (['Starter', 'Main', 'Dessert'] as $course)
                <li>
                    <p class="text-sm font-semibold text-ember">{{ $course }}</p>
                    <p class="mt-1 font-display text-xl leading-snug">[PLACEHOLDER] Dish to be supplied by Chef Olami</p>
                </li>
            @endforeach
        </ol>
    @endif
</article>
