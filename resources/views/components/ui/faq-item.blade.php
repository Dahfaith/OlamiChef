{{--
    One FAQ entry. Native <details>, so it works without JavaScript.
    <x-ui.faq-item question="Do you cater for allergies?">Answer text.</x-ui.faq-item>
--}}
@props([
    'question',
    'open' => false,
])
<details {{ $attributes->class('group border-b-2 border-line py-2') }} @if ($open) open @endif>
    <summary class="flex min-h-tap cursor-pointer list-none items-center justify-between gap-6 py-4 font-display text-xl sm:text-2xl [&::-webkit-details-marker]:hidden">
        <span>{{ $question }}</span>
        <span aria-hidden="true" class="relative h-5 w-5 shrink-0">
            <span class="absolute left-0 top-1/2 h-0.5 w-5 -translate-y-1/2 bg-current"></span>
            <span class="absolute left-1/2 top-0 h-5 w-0.5 -translate-x-1/2 bg-current transition-transform duration-250 ease-soft group-open:rotate-90 group-open:opacity-0"></span>
        </span>
    </summary>
    <div class="max-w-prose pb-6 text-lead">{{ $slot }}</div>
</details>
