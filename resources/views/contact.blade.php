@extends('layouts.app')

@section('title', 'Contact | Olami Chef Collective')

@section('content')
<section class="py-14 px-5 sm:px-8 bg-sandstone border-b border-hairline">
    <div class="mx-auto max-w-6xl space-y-4">
        <span class="text-xs font-semibold uppercase tracking-widest text-gold">Private Concierge</span>
        <h1 class="text-4xl sm:text-5xl font-bold text-obsidian">Contact Olami</h1>
        <p class="text-base text-muted max-w-3xl leading-relaxed">
            For general enquiries, estate partnerships, or bespoke culinary consultations, reach our team below. Ready to submit an event date?
            <a href="{{ route('book') }}" class="text-gold font-semibold underline">Submit a booking request</a>.
        </p>
    </div>
</section>

<section class="py-14 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-6xl grid grid-cols-1 lg:grid-cols-12 gap-10">
        <div class="lg:col-span-5 space-y-6">
            <div class="rounded-2xl border border-hairline bg-sandstone p-8 space-y-5">
                <h2 class="text-2xl font-bold text-obsidian">Direct Concierge</h2>
                <div class="space-y-3 text-sm text-obsidian/80">
                    <p><strong>Location:</strong> {{ $contactInfo['location'] ?? 'South Africa' }}</p>
                    <p><strong>Hours:</strong> {{ $contactInfo['operating_hours'] ?? 'By Private Appointment' }}</p>
                    @if(!empty($contactInfo['concierge_email']))
                        <p><strong>Email:</strong> <a href="mailto:{{ $contactInfo['concierge_email'] }}" class="text-gold">{{ $contactInfo['concierge_email'] }}</a></p>
                    @endif
                    @if(!empty($contactInfo['concierge_phone']))
                        <p><strong>Phone:</strong> <a href="tel:{{ $contactInfo['concierge_phone'] }}" class="text-gold">{{ $contactInfo['concierge_phone'] }}</a></p>
                    @endif
                </div>
            </div>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-hairline bg-white p-8 shadow-sm">
            @if(session('contact_success'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-8 text-center space-y-3">
                    <h3 class="text-2xl font-bold text-emerald-900">Enquiry Received</h3>
                    <p class="text-sm text-emerald-800">Thank you for contacting Olami Chef Collective. Our concierge team will review your message and respond promptly.</p>
                </div>
            @else
                <h2 class="text-2xl font-bold text-obsidian mb-6">Send a Private Message</h2>
                <form method="POST" action="{{ route('contact.submit') }}" class="space-y-5">
                    @csrf
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    @if($errors->any())
                        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Full Name *</label>
                            <input type="text" name="full_name" required value="{{ old('full_name') }}" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Email Address *</label>
                            <input type="email" name="email" required value="{{ old('email') }}" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Phone Number</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+27 ..." class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Enquiry Type *</label>
                            <select name="subject" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                                <option>General Concierge Enquiry</option>
                                <option>Private Dining Consultation</option>
                                <option>Luxury Villa &amp; Estate Partnership</option>
                                <option>Chef Collective Application</option>
                                <option>Media &amp; Press</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Message *</label>
                        <textarea name="message" rows="5" required class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">{{ old('message') }}</textarea>
                    </div>

                    <button type="submit" class="px-8 py-3.5 rounded-full bg-gold text-white text-sm font-semibold hover:bg-gold-light transition-colors">
                        Send Enquiry
                    </button>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
