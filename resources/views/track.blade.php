@extends('layouts.app')

@section('title', 'Track Your Booking Enquiry | Olami Chef Collective')

@section('content')
<section class="py-14 px-5 sm:px-8 bg-sandstone border-b border-hairline">
    <div class="mx-auto max-w-3xl space-y-4">
        <span class="text-xs font-semibold uppercase tracking-widest text-gold">Enquiry Status</span>
        <h1 class="text-4xl sm:text-5xl font-bold text-obsidian">Track Your Booking</h1>
        <p class="text-base text-muted leading-relaxed">
            Enter your unique booking reference number and the email address used when submitting your request.
        </p>
    </div>
</section>

<section class="py-14 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-3xl space-y-8">
        <form method="GET" action="{{ route('track') }}" class="rounded-3xl border border-hairline bg-white p-6 sm:p-8 shadow-sm space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Reference Number *</label>
                    <input type="text" name="reference_number" required value="{{ request('reference_number') }}" placeholder="OCC-2026-1234AB" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm font-mono focus:outline-none focus:border-gold">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Email Address *</label>
                    <input type="email" name="email" required value="{{ request('email') }}" placeholder="name@example.com" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                </div>
            </div>
            <button type="submit" class="px-8 py-3.5 rounded-full bg-gold text-white text-sm font-semibold hover:bg-gold-light transition-colors">
                Check Status
            </button>
        </form>

        @if($notFound)
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-sm text-rose-800">
                No booking enquiry matched that reference number and email address. Please verify both details and try again.
            </div>
        @endif

        @if($booking)
            <div class="rounded-3xl border border-gold/40 bg-sandstone p-8 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline pb-4">
                    <div>
                        <p class="font-mono text-xs text-gold font-semibold">{{ $booking->reference_number }}</p>
                        <h2 class="text-2xl font-bold text-obsidian">{{ $booking->service_name }}</h2>
                    </div>
                    <span class="px-4 py-1.5 rounded-full bg-gold text-white text-xs font-semibold uppercase tracking-wider">
                        {{ \App\Models\Booking::STATUSES[$booking->status] ?? ucfirst($booking->status) }}
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                    <div><span class="text-xs uppercase text-muted block">Preferred Date</span><strong>{{ $booking->preferred_date }}</strong></div>
                    <div><span class="text-xs uppercase text-muted block">Preferred Time</span><strong>{{ $booking->preferred_time }}</strong></div>
                    <div><span class="text-xs uppercase text-muted block">Guests</span><strong>{{ $booking->guest_count }}</strong></div>
                </div>
                <p class="text-xs text-muted">
                    All booking enquiries are personally reviewed by our leadership before formal confirmation.
                </p>
            </div>
        @endif
    </div>
</section>
@endsection
