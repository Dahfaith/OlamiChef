{{--
    Contact. Same form, fields and handling as before (contact.submit,
    honeypot "website"); only the design is new. Contact details show only
    when they are filled in admin.
--}}
@extends('layouts.site')

@php
    $info = $contactInfo ?? [];
    $email = trim((string) ($info['concierge_email'] ?? ''));
    $phone = trim((string) ($info['concierge_phone'] ?? ''));
    // The floating WhatsApp button is hidden on this page; it is a normal link here instead.
    $whatsapp = \App\Support\WhatsApp::url($info['whatsapp_number'] ?? null, 'the contact page');
    $subjects = [
        'General Concierge Enquiry' => 'General enquiry',
        'Private Dining Consultation' => 'Private dining consultation',
        'Luxury Villa & Estate Partnership' => 'Villa and estate partnership',
        'Chef Collective Application' => 'Joining the chef collective',
        'Media & Press' => 'Media and press',
    ];
@endphp

@section('title', 'Contact · Olami Chef Collective')
@section('meta_description', 'Contact Olami Chef Collective for general enquiries, estate partnerships and culinary consultations.')
@section('no_whatsapp', '1')

@section('content')
    <x-ui.page-header tone="saffron" title="Contact" size="lg">
        <x-slot:intro>
            For general enquiries, estate partnerships or culinary consultations, send us a message.
            Planning an event? <a href="{{ route('book') }}" class="link">Send a booking request</a>.
        </x-slot:intro>
    </x-ui.page-header>

    <x-ui.section tone="light" labelledby="contact-form-title">
        <div class="grid gap-16 lg:grid-cols-[minmax(0,7fr)_minmax(0,4fr)] lg:gap-24">
            <div>
                @if (session('contact_success'))
                    <div role="status" class="tone-blush p-8 sm:p-12">
                        <h2 id="contact-form-title" class="text-display-md">Thank you</h2>
                        <p class="mt-6 text-lead">Your message has reached us, and we’ll reply soon.</p>
                        <a href="{{ route('home') }}" class="link mt-8 inline-flex min-h-tap items-center">Back to the homepage</a>
                    </div>
                @else
                    <h2 id="contact-form-title" class="text-display-md">Send a message</h2>
                    @if ($errors->any())
                        <div role="alert" class="mt-8 border-l-4 border-ember bg-white p-5">
                            <p class="font-semibold">Please check the form.</p>
                            <p class="mt-1">{{ $errors->first() }}</p>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('contact.submit') }}" class="mt-10 space-y-6" novalidate>
                        @csrf
                        <div class="hidden" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <div class="grid gap-6 sm:grid-cols-2">
                            <x-ui.field name="full_name" label="Full name" required autocomplete="name" />
                            <x-ui.field name="email" label="Email" type="email" required autocomplete="email" />
                        </div>
                        <div class="grid gap-6 sm:grid-cols-2">
                            <x-ui.field name="phone" label="Phone" type="tel" autocomplete="tel" placeholder="+27 ..." />
                            <x-ui.field name="subject" label="What is it about?" type="select" required :options="$subjects" value="General Concierge Enquiry" />
                        </div>
                        <x-ui.field name="message" label="Message" type="textarea" required hint="At least 10 characters." />
                        <x-ui.consent-note />
                        <x-ui.button type="submit">Send message</x-ui.button>
                    </form>
                @endif
            </div>

            @if ($email || $phone || $whatsapp || filled($info['location'] ?? null) || filled($info['operating_hours'] ?? null))
                <aside aria-labelledby="contact-details-title" class="tone-aubergine self-start p-8 sm:p-10">
                    <h2 id="contact-details-title" class="font-display text-display-sm">Get in touch</h2>
                    <dl class="mt-8 space-y-6">
                        @if (filled($info['location'] ?? null))
                            <div><dt class="text-sm text-muted-on-dark">Where</dt><dd class="mt-1 text-lead">{{ $info['location'] }}</dd></div>
                        @endif
                        @if (filled($info['operating_hours'] ?? null))
                            <div><dt class="text-sm text-muted-on-dark">Hours</dt><dd class="mt-1 text-lead">{{ $info['operating_hours'] }}</dd></div>
                        @endif
                        @if ($email)
                            <div><dt class="text-sm text-muted-on-dark">Email</dt><dd><a href="mailto:{{ $email }}" class="inline-flex min-h-tap items-center text-lead underline underline-offset-4 hover:text-saffron">{{ $email }}</a></dd></div>
                        @endif
                        @if ($phone)
                            <div><dt class="text-sm text-muted-on-dark">Phone</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="inline-flex min-h-tap items-center text-lead underline underline-offset-4 hover:text-saffron">{{ $phone }}</a></dd></div>
                        @endif
                        @if ($whatsapp)
                            <div><dt class="text-sm text-muted-on-dark">WhatsApp</dt><dd><a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-tap items-center text-lead underline underline-offset-4 hover:text-saffron">Message us on WhatsApp<span class="sr-only"> (opens in a new tab)</span></a></dd></div>
                        @endif
                    </dl>
                </aside>
            @endif
        </div>
    </x-ui.section>
@endsection
