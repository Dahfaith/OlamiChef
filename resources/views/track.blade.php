{{--
    Track a booking. Needs the reference and the email address used, so a
    changed or guessed reference alone shows nothing. The form posts, so the
    email address never goes in a URL (old GET links still work). Shows the
    status and the "when" only: no address, dietary or allergy details.
    Event dates and times are shown as the guest entered them.
--}}
@extends('layouts.site')

@php use App\Support\BookingForm; @endphp

@section('title', 'Track a booking · Olami Chef Collective')
@section('meta_description', 'Check the status of your Olami Chef Collective booking enquiry.')
@section('no_whatsapp', '1')

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-ui.page-header tone="blush" title="Track a booking" size="lg">
        <x-slot:intro>Enter your reference and the email address you used for the enquiry.</x-slot:intro>
    </x-ui.page-header>

    <x-ui.section tone="light" labelledby="track-form-title">
        <div class="grid gap-16 lg:grid-cols-2 lg:gap-20">
            <div>
                <h2 id="track-form-title" class="sr-only">Find your enquiry</h2>
                <form method="POST" action="{{ BookingForm::url('track.lookup') }}" class="space-y-6" data-once>
                    @csrf
                    <x-ui.field name="reference_number" label="Reference" required :value="$reference" placeholder="OCC-2026-1234AB" autocapitalize="characters" spellcheck="false" autocomplete="off" class="font-sans" />
                    <x-ui.field name="email" label="Email" type="email" required autocomplete="email" />
                    <x-ui.button type="submit" data-busy-label="Checking…"><span data-label>Check status</span></x-ui.button>
                </form>
                <x-ui.whatsapp-link page="the booking tracking page" class="mt-8">Questions about your enquiry? Message us on WhatsApp</x-ui.whatsapp-link>
            </div>

            <div aria-live="polite">
                @if ($notFound)
                    <div class="border-l-4 border-ember bg-white p-6">
                        <p class="font-semibold">We couldn’t find that enquiry.</p>
                        <p class="mt-2">No enquiry matches that reference and email address. Please check both and try again.</p>
                    </div>
                @endif

                @if ($booking)
                    <article class="tone-aubergine p-6 sm:p-12" aria-labelledby="booking-result-title">
                        <p class="whitespace-nowrap font-sans text-sm font-semibold tracking-wide text-muted-on-dark">{{ $booking->reference_number }}</p>
                        <h3 id="booking-result-title" class="mt-2 text-display-sm">{{ $booking->service_name }}</h3>
                        <p class="mt-6"><span class="inline-flex rounded-full bg-saffron px-4 py-1.5 text-sm font-semibold text-aubergine"><span class="sr-only">Status: </span>{{ \App\Models\Booking::STATUSES[$booking->status] ?? ucfirst(str_replace('_', ' ', $booking->status)) }}</span></p>
                        @php $rows = collect(BookingForm::bookingSummary($booking, contact: false))->except(1)->flatten(1); @endphp
                        @if ($rows->isNotEmpty())
                            <dl class="mt-8 grid gap-6 sm:grid-cols-3">
                                @foreach ($rows as [$label, $value])
                                    <div><dt class="text-sm text-muted-on-dark">{{ $label }}</dt><dd class="mt-1 text-lead">{{ $value }}</dd></div>
                                @endforeach
                            </dl>
                        @endif
                        <p class="mt-8 text-sm text-muted-on-dark">Every enquiry is reviewed before it is confirmed.</p>
                    </article>
                @endif
            </div>
        </div>
    </x-ui.section>
@endsection
