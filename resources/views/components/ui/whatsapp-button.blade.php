{{--
    Floating WhatsApp button: the round icon only, on every page except the
    forms (Booking, Confirmation, Contact, Track), which put
    <x-ui.whatsapp-link> in the page instead (layout: @section('no_whatsapp')).
    app.js hides it while the footer is on screen. Hidden entirely when no
    number is set in admin. The message never contains guest details.
    <x-ui.whatsapp-button :number="$contactInfo['whatsapp_number']" page="Private dining" />
--}}
@props([
    'number' => null,
    'page' => null,
    'message' => null,
])
@php $href = \App\Support\WhatsApp::url($number, $page, $message); @endphp

@if ($href)
    <a
        href="{{ $href }}"
        data-whatsapp
        target="_blank"
        rel="noopener noreferrer"
        {{ $attributes->class('fixed bottom-4 right-4 z-40 inline-flex h-14 w-14 items-center justify-center rounded-full bg-aubergine shadow-[0_10px_30px_-10px_rgb(42_21_38/0.6)] transition-[transform,opacity,visibility] duration-250 ease-soft hover:-translate-y-0.5 data-[hidden=true]:invisible data-[hidden=true]:translate-y-4 data-[hidden=true]:opacity-0 sm:bottom-6 sm:right-6') }}
    >
        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#25D366] text-aubergine">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.52 2 2.06 6.46 2.06 11.97c0 1.77.47 3.48 1.34 5L2 22l5.17-1.36a9.9 9.9 0 0 0 4.86 1.24c5.52 0 9.98-4.46 9.98-9.97S17.56 2 12.04 2Zm5.81 14.12c-.25.7-1.44 1.34-2 1.42-.52.08-1.17.11-1.89-.12-.44-.14-1-.33-1.72-.64-3.02-1.3-4.99-4.33-5.14-4.53-.14-.2-1.22-1.63-1.22-3.1 0-1.46.77-2.18 1.04-2.48.27-.3.6-.37.8-.37l.56.01c.19 0 .42-.06.66.51.25.6.84 2.07.92 2.22.08.16.12.34.02.55-.1.2-.14.33-.3.51l-.45.53c-.14.16-.3.33-.13.63.17.3.77 1.27 1.64 2.05 1.13 1.01 2.08 1.33 2.38 1.47.3.16.47.13.64-.08.17-.2.75-.87.95-1.17.2-.3.4-.25.67-.14.28.1 1.77.83 2.07.98.3.16.5.22.57.35.08.12.08.73-.17 1.43Z"/></svg>
        </span>
        <span class="sr-only">WhatsApp us (opens in a new tab)</span>
    </a>
@endif
