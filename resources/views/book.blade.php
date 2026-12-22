@extends('layouts.app')

@section('title', 'Book an Experience | Olami Chef Collective')

@section('content')
<section class="py-14 px-5 sm:px-8 bg-sandstone border-b border-hairline">
    <div class="mx-auto max-w-4xl space-y-4">
        <span class="text-xs font-semibold uppercase tracking-widest text-gold">Private Reservations</span>
        <h1 class="text-4xl sm:text-5xl font-bold text-obsidian">Book an Experience</h1>
        <p class="text-base text-muted max-w-2xl leading-relaxed">
            Share your occasion details below. Every request is personally reviewed by our leadership before formal confirmation and chef assignment.
        </p>
    </div>
</section>

<section class="py-12 px-5 sm:px-8 bg-white">
    <div class="mx-auto max-w-4xl">
        @if(session('booking_confirmed'))
            @php $conf = session('booking_confirmed'); @endphp
            <div class="rounded-3xl border border-gold/40 bg-sandstone p-8 sm:p-12 text-center space-y-6">
                <div class="w-14 h-14 rounded-full bg-gold text-white flex items-center justify-center mx-auto text-2xl font-bold">✓</div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-gold mb-1">Enquiry Submitted</p>
                    <h2 class="text-3xl font-bold text-obsidian">Thank You, {{ $conf['full_name'] ?? 'Guest' }}</h2>
                </div>
                <div class="bg-white border border-hairline rounded-2xl py-4 px-6 inline-block">
                    <span class="block text-[11px] uppercase tracking-widest text-muted mb-1">Booking Reference Number</span>
                    <span class="font-mono text-xl font-bold text-obsidian">{{ $conf['reference_number'] }}</span>
                </div>
                @if(!empty($conf['service_name']))
                <div class="max-w-md mx-auto text-left border-y border-hairline py-4 space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-muted">Experience</span><strong>{{ $conf['service_name'] }}</strong></div>
                    <div class="flex justify-between"><span class="text-muted">Date &amp; Time</span><strong>{{ $conf['preferred_date'] }} at {{ $conf['preferred_time'] }}</strong></div>
                    <div class="flex justify-between"><span class="text-muted">Location</span><strong>{{ $conf['event_location'] }}</strong></div>
                    <div class="flex justify-between"><span class="text-muted">Guests</span><strong>{{ $conf['guest_count'] }}</strong></div>
                </div>
                @endif
                <p class="text-xs text-muted max-w-lg mx-auto leading-relaxed">
                    An acknowledgement email has been sent to <strong>{{ $conf['email'] ?? 'your email' }}</strong>. Please note that this submission is an enquiry and is subject to personal review and formal approval by our team.
                </p>
                <a href="{{ route('home') }}" class="inline-flex items-center px-7 py-3.5 rounded-full bg-gold text-white text-sm font-semibold hover:bg-gold-light">
                    Return Home →
                </a>
            </div>
        @else
            <div class="rounded-3xl border border-hairline bg-white p-6 sm:p-10 shadow-sm space-y-8">
                <div class="rounded-2xl bg-olive border border-gold/25 p-5 text-xs sm:text-sm text-obsidian/85 leading-relaxed">
                    <strong>Enquiry &amp; Owner Approval Process:</strong> Submitting this form initiates a private booking enquiry, not an instant reservation. Our team personally reviews every request and will contact you once approved.
                </div>

                @if($errors->any())
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('book.store') }}" class="space-y-8">
                    @csrf
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="space-y-5">
                        <h2 class="text-xl font-bold text-obsidian border-b border-hairline pb-2">1. Host Information</h2>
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
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Country Code *</label>
                                <select name="phone_country_code" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                                    @foreach(['+27' => 'ZA (+27)', '+44' => 'UK (+44)', '+1' => 'US/CA (+1)', '+971' => 'UAE (+971)', '+33' => 'FR (+33)', '+49' => 'DE (+49)', '+61' => 'AU (+61)', '+234' => 'NG (+234)'] as $code => $label)
                                        <option value="{{ $code }}" {{ old('phone_country_code', '+27') === $code ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Phone Number *</label>
                                <input type="tel" name="phone_number" required value="{{ old('phone_number') }}" placeholder="82 000 0000" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <h2 class="text-xl font-bold text-obsidian border-b border-hairline pb-2">2. Experience &amp; Event Details</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Selected Culinary Service *</label>
                                <select name="service_slug" required class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                                    @foreach($services as $svc)
                                        <option value="{{ $svc->slug }}" {{ (old('service_slug', $selectedServiceSlug) === $svc->slug) ? 'selected' : '' }}>
                                            {{ $svc->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Number of Guests *</label>
                                <input type="number" name="guest_count" required min="1" max="2000" value="{{ old('guest_count', 8) }}" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Preferred Booking Date *</label>
                                <input type="date" name="preferred_date" required min="{{ date('Y-m-d') }}" value="{{ old('preferred_date') }}" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Preferred Time *</label>
                                <input type="time" name="preferred_time" required value="{{ old('preferred_time', '19:00') }}" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Event Location *</label>
                                <input type="text" name="event_location" required value="{{ old('event_location') }}" placeholder="e.g. Constantia, Cape Town" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Preferred Chef (Optional)</label>
                                <select name="preferred_chef_id" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                                    <option value="">Recommend a Chef for Me</option>
                                    @foreach($chefs as $chef)
                                        <option value="{{ $chef->id }}" {{ (string) old('preferred_chef_id', $selectedChefId) === (string) $chef->id ? 'selected' : '' }}>
                                            {{ $chef->name }} — {{ $chef->title }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-5">
                        <h2 class="text-xl font-bold text-obsidian border-b border-hairline pb-2">3. Culinary Direction &amp; Dietary Notes</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Cuisine Preferences</label>
                                <input type="text" name="cuisine_preferences" value="{{ old('cuisine_preferences') }}" placeholder="Modern South African, Seafood, French..." class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Dietary Requirements</label>
                                <input type="text" name="dietary_requirements" value="{{ old('dietary_requirements') }}" placeholder="Halal, Pescatarian, Allergies..." class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Special Requests</label>
                            <textarea name="special_requests" rows="3" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">{{ old('special_requests') }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-muted mb-1.5">Additional Event Information</label>
                            <textarea name="additional_info" rows="3" class="w-full rounded-xl border border-hairline px-4 py-3 text-sm focus:outline-none focus:border-gold">{{ old('additional_info') }}</textarea>
                        </div>
                    </div>

                    <button type="submit" class="w-full sm:w-auto px-10 py-4 rounded-full bg-gold text-white text-sm font-semibold shadow-md hover:bg-gold-light transition-colors">
                        Submit Booking Request
                    </button>
                </form>
            </div>
        @endif
    </div>
</section>
@endsection
