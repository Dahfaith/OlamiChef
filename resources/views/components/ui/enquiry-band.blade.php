{{--
    Closing call to action for inner pages. One main button.
    <x-ui.enquiry-band :service="$service" />   carries the experience to /book
--}}
@props([
    'title' => null,
    'service' => null,
    'chef' => null,
    'label' => 'Plan an evening',
    'tone' => 'ember',
])
@php
    $title ??= \App\Models\SiteSetting::getValue('homepage')['enquiry_title'] ?? 'What are we celebrating?';
    $params = array_filter(['service' => $service?->slug, 'chef' => $chef?->id]);
@endphp
<x-ui.section :tone="$tone" labelledby="enquiry-band-title">
    <div class="flex flex-col gap-10 lg:flex-row lg:items-end lg:justify-between">
        <h2 id="enquiry-band-title" class="max-w-4xl text-display-lg">{{ $title }}</h2>
        <x-ui.button :href="route('book', $params)" variant="on-dark" class="shrink-0 self-start lg:self-auto">{{ $label }}</x-ui.button>
    </div>
</x-ui.section>
