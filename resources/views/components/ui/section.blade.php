{{--
    Full-width section with a colour tone and the page container.
    <x-ui.section tone="blush" labelledby="faq-title"> ... </x-ui.section>
    Tones: light, white, saffron, blush, aubergine, ember.
--}}
@props([
    'tone' => 'light',
    'labelledby' => null,
    'padded' => true,
    'contained' => true,
])
<section
    {{ $attributes->class(["tone-{$tone}", 'py-section' => $padded]) }}
    @if ($labelledby) aria-labelledby="{{ $labelledby }}" @endif
>
    @if ($contained)
        <div class="container-page">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</section>
