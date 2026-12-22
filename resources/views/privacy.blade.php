{{--
    POPIA privacy notice. DRAFT FOR LEGAL REVIEW: it is a 404 in production
    until config('olami.privacy_approved') is set to true after review, and
    the pre-launch check fails while it is false. Every [PLACEHOLDER] must be
    supplied by the business; nothing here is legal advice.
--}}
@extends('layouts.site')

@php
    $name = $contact['business_name'] ?? 'Olami Chef Collective';
    $approved = (bool) config('olami.privacy_approved');
@endphp

@section('title', 'Privacy notice · Olami Chef Collective')
@section('meta_description', 'How Olami Chef Collective collects and uses personal information under POPIA.')
@section('whatsapp_page', 'the privacy notice')

@unless ($approved)
    @push('head')<meta name="robots" content="noindex">@endpush
@endunless

@section('content')
    <x-ui.page-header tone="light" title="Privacy notice" size="lg">
        @unless ($approved)
            <x-slot:intro>
                <span class="block border-l-4 border-ember bg-white p-5 text-base">
                    <strong>Draft for legal review.</strong> This notice is not on the live site. It must be checked by a
                    qualified adviser against POPIA before it is approved, and every [PLACEHOLDER] must be filled in.
                </span>
            </x-slot:intro>
        @endunless
    </x-ui.page-header>

    <x-ui.section tone="white" labelledby="privacy-body-title">
        <h2 id="privacy-body-title" class="sr-only">The notice</h2>
        <div class="prose-olami max-w-prose space-y-12 text-lead">
            <section aria-labelledby="p-who">
                <h3 id="p-who" class="text-display-sm">Who we are</h3>
                <p class="mt-4">{{ $name }} ([PLACEHOLDER] registered legal name and registration number) is the responsible party for the personal information described here, under the Protection of Personal Information Act 4 of 2013 (POPIA).</p>
                <p class="mt-4">Information officer: [PLACEHOLDER] name, email and phone number. The information officer must be registered with the Information Regulator.</p>
            </section>

            <section aria-labelledby="p-what">
                <h3 id="p-what" class="text-display-sm">What we collect</h3>
                <p class="mt-4">Only what you give us in our booking and contact forms:</p>
                <ul class="mt-4 list-disc space-y-2 pl-6">
                    <li>your name, email address and phone number;</li>
                    <li>event details: date, time, location, number of guests, the experience and chef you prefer;</li>
                    <li>food preferences, dietary needs and allergies, and anything else you choose to tell us.</li>
                </ul>
                <p class="mt-4">Allergies and some dietary needs can reveal health or religious information, which POPIA treats as special personal information. [PLACEHOLDER: legal adviser to confirm the basis for processing this, e.g. your consent when you submit the form.]</p>
            </section>

            <section aria-labelledby="p-why">
                <h3 id="p-why" class="text-display-sm">Why we use it</h3>
                <ul class="mt-4 list-disc space-y-2 pl-6">
                    <li>to reply to your enquiry and plan, quote for and run your event;</li>
                    <li>to keep your food safe for you and your guests;</li>
                    <li>to keep records we are required to keep by law.</li>
                </ul>
                <p class="mt-4">We do not sell your information, and we do not use it for marketing unless you ask us to. [PLACEHOLDER: confirm.]</p>
            </section>

            <section aria-labelledby="p-share">
                <h3 id="p-share" class="text-display-sm">Who we share it with</h3>
                <ul class="mt-4 list-disc space-y-2 pl-6">
                    <li>the chef and team assigned to your event, only as much as they need;</li>
                    <li>our website host, which stores the information: [PLACEHOLDER] hosting provider and the country where data is stored;</li>
                    <li>our email provider, once one is connected: [PLACEHOLDER].</li>
                </ul>
                <p class="mt-4">If information is stored outside South Africa, POPIA section 72 applies. [PLACEHOLDER: legal adviser to confirm the safeguards in place.]</p>
            </section>

            <section aria-labelledby="p-keep">
                <h3 id="p-keep" class="text-display-sm">How long we keep it</h3>
                <p class="mt-4">[PLACEHOLDER] retention period for enquiries that do not go ahead, for completed bookings, and for financial records.</p>
            </section>

            <section aria-labelledby="p-cookies">
                <h3 id="p-cookies" class="text-display-sm">Cookies</h3>
                <p class="mt-4">This website uses only the cookies it needs to work, such as keeping forms secure. It does not use advertising or analytics cookies. [PLACEHOLDER: update if analytics are added.]</p>
            </section>

            <section aria-labelledby="p-rights">
                <h3 id="p-rights" class="text-display-sm">Your rights</h3>
                <p class="mt-4">You may ask to see the personal information we hold about you, ask us to correct or delete it, or object to how we use it. Contact the information officer above.</p>
                <p class="mt-4">You may also complain to the Information Regulator of South Africa. [PLACEHOLDER: Regulator contact details, to be confirmed at review.]</p>
            </section>

            <p class="text-sm text-muted">Last updated: [PLACEHOLDER] date of approval.</p>
        </div>
    </x-ui.section>
@endsection
