{{--
    Labelled stand-in for content the owner still has to supply.
    <x-ui.placeholder label="Plated dish photo" class="aspect-[4/5] rounded-arch" />

    Outside production it shows "[PLACEHOLDER] label". In production it shows
    a plain tinted block with no text, as a second line of defence. The
    data-placeholder attribute stays in both, so the pre-launch check can
    find any placeholder that is still on a page.
--}}
@props([
    'label' => 'Content to come',
])
@php
    // No label wherever drafts are hidden (always in production).
    $isProduction = ! \App\Support\Content::drafts();
@endphp
<div
    data-placeholder="{{ $label }}"
    role="img"
    aria-label="{{ $isProduction ? 'Image coming soon' : 'Placeholder: ' . $label }}"
    {{ $attributes->class('placeholder-media') }}
>
    @unless ($isProduction)
        <span class="mx-6 max-w-[16rem] rounded-full bg-light/90 px-4 py-2 text-sm font-semibold">
            [PLACEHOLDER] {{ $label }}
        </span>
    @endunless
</div>
