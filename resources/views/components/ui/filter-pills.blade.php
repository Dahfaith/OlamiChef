{{--
    Filter buttons for a [data-filter-group]. Options are value => label.
    <x-ui.filter-pills label="Filter dishes by region" :options="['west-coast' => 'West Coast']" />
    Without JavaScript the buttons do nothing and every item stays visible.
--}}
@props([
    'options' => [],
    'label' => 'Filter',
    'allLabel' => 'All',
])
<div role="group" aria-label="{{ $label }}" {{ $attributes->class('flex flex-wrap gap-3') }}>
    <button type="button" class="pill" data-filter-value="all" aria-pressed="true">{{ $allLabel }}</button>
    @foreach ($options as $value => $text)
        <button type="button" class="pill" data-filter-value="{{ $value }}" aria-pressed="false">{{ $text }}</button>
    @endforeach
</div>
