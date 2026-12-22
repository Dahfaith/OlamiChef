{{--
    Booking enquiry. New design only: the form posts the same fields to the
    same route (book.store) with the same validation and honeypot. The
    step-by-step version comes in Stage 4.

    No email provider is connected yet, so the confirmation never tells the
    guest to check their email: it gives the reference and a tracking link.
--}}
@extends('layouts.site')

@php
    use App\Support\Format;
    $conf = session('booking_confirmed');
    $serviceOptions = $services->pluck('title', 'slug')->all();
    $chefOptions = $chefs->mapWithKeys(fn ($c) => [$c->id => trim($c->name . ($c->title ? ' · ' . $c->title : ''))])->all();
    $codes = ['+27' => 'ZA (+27)', '+44' => 'UK (+44)', '+1' => 'US/CA (+1)', '+971' => 'UAE (+971)', '+33' => 'FR (+33)', '+49' => 'DE (+49)', '+61' => 'AU (+61)', '+234' => 'NG (+234)'];
    $today = now(Format::TIMEZONE)->format('Y-m-d');
@endphp

@section('title', ($conf ? 'Enquiry received' : 'Plan an evening') . ' · Olami Chef Collective')
@section('meta_description', 'Send a booking enquiry to Olami Chef Collective. Every request is reviewed before it is confirmed.')
@section('whatsapp_page', 'the booking page')

@push('head')
    @if ($conf)<meta name="robots" content="noindex">@endif
@endpush

@section('content')
    @if ($conf)
        <x-ui.page-header tone="saffron" title="Enquiry received" size="lg">
            <x-slot:intro>
                Thank you{{ filled($conf['full_name'] ?? null) ? ', ' . \Illuminate\Support\Str::before($conf['full_name'], ' ') : '' }}.
                This is an enquiry, not yet a booking: we’ll review it and contact you to confirm.
            </x-slot:intro>
        </x-ui.page-header>

        <x-ui.section tone="light" labelledby="reference-title">
            <div class="grid gap-12 lg:grid-cols-2 lg:gap-20">
                <div class="tone-aubergine self-start p-8 sm:p-12">
                    <h2 id="reference-title" class="text-sm text-muted-on-dark">Your reference</h2>
                    <p class="mt-3 break-all font-display text-display-md">{{ $conf['reference_number'] }}</p>
                    <p class="mt-6 text-lead text-muted-on-dark">Keep this reference. With it and your email address you can check your enquiry at any time.</p>
                    <x-ui.button :href="route('track', ['reference_number' => $conf['reference_number']])" variant="on-dark" class="mt-8">Track this enquiry</x-ui.button>
                </div>
                @if (! empty($conf['service_name']))
                    <div>
                        <h2 class="text-display-sm">What you sent</h2>
                        <dl class="mt-8 divide-y divide-line border-y border-line">
                            <div class="flex flex-wrap justify-between gap-x-6 gap-y-1 py-4"><dt class="text-muted">Experience</dt><dd class="font-semibold">{{ $conf['service_name'] }}</dd></div>
                            <div class="flex flex-wrap justify-between gap-x-6 gap-y-1 py-4"><dt class="text-muted">Date</dt><dd class="font-semibold">{{ Format::eventDate($conf['preferred_date']) }}</dd></div>
                            <div class="flex flex-wrap justify-between gap-x-6 gap-y-1 py-4"><dt class="text-muted">Time</dt><dd class="font-semibold">{{ Format::eventTime($conf['preferred_time']) }}</dd></div>
                            <div class="flex flex-wrap justify-between gap-x-6 gap-y-1 py-4"><dt class="text-muted">Location</dt><dd class="font-semibold">{{ $conf['event_location'] }}</dd></div>
                            <div class="flex flex-wrap justify-between gap-x-6 gap-y-1 py-4"><dt class="text-muted">Guests</dt><dd class="font-semibold">{{ $conf['guest_count'] }}</dd></div>
                        </dl>
                        <a href="{{ route('home') }}" class="link mt-8 inline-flex min-h-tap items-center">Back to the homepage</a>
                    </div>
                @endif
            </div>
        </x-ui.section>
    @else
        <x-ui.page-header tone="ember" title="Plan an evening" size="lg">
            <x-slot:intro>
                Tell us about your occasion. This sends an enquiry, not an instant reservation: we review every request and contact you to confirm.
            </x-slot:intro>
        </x-ui.page-header>

        <x-ui.section tone="light" labelledby="booking-form-title">
            <h2 id="booking-form-title" class="sr-only">Booking enquiry form</h2>
            @if ($errors->any())
                <div role="alert" class="mb-12 max-w-3xl border-l-4 border-ember bg-white p-5">
                    <p class="font-semibold">Please check the form.</p>
                    <p class="mt-1">{{ $errors->first() }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('book.store') }}" class="max-w-4xl space-y-16" novalidate>
                @csrf
                <div class="hidden" aria-hidden="true">
                    <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>

                <fieldset class="grid gap-6 sm:grid-cols-2">
                    <legend class="mb-8 font-display text-display-sm"><span aria-hidden="true" class="text-ember">1 · </span>Your occasion</legend>
                    <x-ui.field name="service_slug" label="Experience" type="select" required :options="$serviceOptions" :value="$selectedServiceSlug" class="sm:col-span-2" />
                    <x-ui.field name="preferred_date" label="Date" type="date" required :min="$today" />
                    <x-ui.field name="preferred_time" label="Time" type="time" required value="19:00" />
                    <x-ui.field name="event_location" label="Where" required placeholder="e.g. Constantia, Cape Town" />
                    <x-ui.field name="guest_count" label="Number of guests" type="number" required min="1" max="2000" value="8" inputmode="numeric" />
                    @if ($chefOptions)
                        <x-ui.field name="preferred_chef_id" label="Preferred chef" type="select" :options="$chefOptions" :value="$selectedChefId" placeholder="Suggest a chef for me" class="sm:col-span-2" />
                    @endif
                </fieldset>

                <fieldset class="grid gap-6 sm:grid-cols-2">
                    <legend class="mb-8 font-display text-display-sm"><span aria-hidden="true" class="text-ember">2 · </span>Food</legend>
                    <x-ui.field name="cuisine_preferences" label="Cuisine you’d like" placeholder="e.g. Modern South African, seafood" />
                    <x-ui.field name="dietary_requirements" label="Dietary needs and allergies" placeholder="e.g. Halal, pescatarian, nut allergy" />
                    <x-ui.field name="special_requests" label="Special requests" type="textarea" class="sm:col-span-2" />
                    <x-ui.field name="additional_info" label="Anything else about the event" type="textarea" class="sm:col-span-2" />
                </fieldset>

                <fieldset class="grid gap-6 sm:grid-cols-2">
                    <legend class="mb-8 font-display text-display-sm"><span aria-hidden="true" class="text-ember">3 · </span>Your details</legend>
                    <x-ui.field name="full_name" label="Full name" required autocomplete="name" class="sm:col-span-2" />
                    <x-ui.field name="email" label="Email" type="email" required autocomplete="email" class="sm:col-span-2" />
                    <x-ui.field name="phone_country_code" label="Country code" type="select" required :options="$codes" value="+27" placeholder="Choose a code" />
                    <x-ui.field name="phone_number" label="Phone number" type="tel" required autocomplete="tel-national" placeholder="82 000 0000" />
                </fieldset>

                <div class="space-y-6">
                    <x-ui.consent-note />
                    <x-ui.button type="submit">Send enquiry</x-ui.button>
                </div>
            </form>
        </x-ui.section>
    @endif
@endsection
