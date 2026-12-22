{{--
    WhatsApp as a normal link inside the page, for the form pages where the
    floating button is hidden. Shows nothing when no number is set in admin.
    <x-ui.whatsapp-link page="the booking page">Prefer WhatsApp? Message us</x-ui.whatsapp-link>
--}}
@props(['page' => null])
@php $href = \App\Support\WhatsApp::url(\App\Support\WhatsApp::number(), $page); @endphp
@if ($href)
    <p {{ $attributes->class('text-base') }}>
        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" class="link inline-flex min-h-tap items-center" data-whatsapp-link>
            {{ $slot->isEmpty() ? 'Prefer WhatsApp? Message us' : $slot }}<span class="sr-only"> (opens in a new tab)</span>
        </a>
    </p>
@endif
