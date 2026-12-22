{{--
    Track a booking. Same GET lookup as before (reference_number + email);
    new design only. Event date and time are shown as the guest entered them.
--}}
@extends('layouts.site')

@php use App\Support\Format; @endphp

@section('title', 'Track a booking · Olami Chef Collective')
@section('meta_description', 'Check the status of your Olami Chef Collective booking enquiry.')
@section('whatsapp_page', 'the booking tracking page')

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-ui.page-header tone="blush" title="Track a booking" size="lg">
        <x-slot:intro>Enter your reference and the email address you used for the enquiry.</x-slot:intro>
    </x-ui.page-header>

    <x-ui.section tone="light" labelledby="track-form-title">
        <div class="grid gap-16 lg:grid-cols-2 lg:gap-20">
            <div>
                <h2 id="track-form-title" class="sr-only">Find your enquiry</h2>
                <form method="GET" action="{{ route('track') }}" class="space-y-6">
                    <x-ui.field name="reference_number" label="Reference" required :value="request('reference_number')" placeholder="OCC-2026-1234AB" autocapitalize="characters" spellcheck="false" />
                    <x-ui.field name="email" label="Email" type="email" required :value="request('email')" autocomplete="email" />
                    <x-ui.button type="submit">Check status</x-ui.button>
                </form>
            </div>

            <div aria-live="polite">
                @if ($notFound)
                    <div class="border-l-4 border-ember bg-white p-6">
                        <p class="font-semibold">We couldn’t find that enquiry.</p>
                        <p class="mt-2">No enquiry matches that reference and email address. Please check both and try again.</p>
                    </div>
                @endif

                @if ($booking)
                    <article class="tone-aubergine p-8 sm:p-12" aria-labelledby="booking-result-title">
                        <p class="break-all text-sm text-muted-on-dark">{{ $booking->reference_number }}</p>
                        <h3 id="booking-result-title" class="mt-2 text-display-sm">{{ $booking->service_name }}</h3>
                        <p class="mt-6"><span class="inline-flex rounded-full bg-saffron px-4 py-1.5 text-sm font-semibold text-aubergine"><span class="sr-only">Status: </span>{{ \App\Models\Booking::STATUSES[$booking->status] ?? ucfirst(str_replace('_', ' ', $booking->status)) }}</span></p>
                        <dl class="mt-8 grid gap-6 sm:grid-cols-3">
                            <div><dt class="text-sm text-muted-on-dark">Date</dt><dd class="mt-1 text-lead">{{ Format::eventDate($booking->preferred_date) }}</dd></div>
                            <div><dt class="text-sm text-muted-on-dark">Time</dt><dd class="mt-1 text-lead">{{ Format::eventTime($booking->preferred_time) }}</dd></div>
                            <div><dt class="text-sm text-muted-on-dark">Guests</dt><dd class="mt-1 text-lead">{{ $booking->guest_count }}</dd></div>
                        </dl>
                        <p class="mt-8 text-sm text-muted-on-dark">Every enquiry is reviewed before it is confirmed.</p>
                    </article>
                @endif
            </div>
        </div>
    </x-ui.section>
@endsection
