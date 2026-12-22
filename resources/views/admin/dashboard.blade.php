@extends('admin.layout')

@section('title', 'Overview')

@section('content')
    <div>
        <h1 class="adm-h1">Overview</h1>
        <p class="mt-2 text-muted">Today in South Africa: {{ \App\Support\Format::longDate(\App\Support\BookingForm::today()) }}</p>
    </div>

    @unless ($emailOn)
        <div class="rounded-2xl border-l-4 border-saffron bg-white p-4">
            <p class="font-semibold">Email is off.</p>
            <p class="mt-1 text-muted">No email provider is connected, so guests get no emails from the site. Reply to new bookings by phone, WhatsApp or your own email.</p>
        </div>
    @endunless

    <section aria-labelledby="counts-title">
        <h2 id="counts-title" class="sr-only">Bookings by status</h2>
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach (\App\Models\Booking::STATUSES as $key => $label)
                <li>
                    <a href="{{ route('admin.bookings.index', ['status' => $key]) }}"
                       class="block rounded-3xl border p-4 transition-colors hover:border-aubergine {{ $key === 'new' ? 'border-saffron bg-saffron' : 'border-line bg-white' }}">
                        <span class="block text-sm font-semibold">{{ $label }}</span>
                        <span class="mt-1 block font-display text-4xl">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-sm text-muted">{{ $total }} {{ $total === 1 ? 'booking' : 'bookings' }} in all. @if ($unread)<a href="{{ route('admin.enquiries.index') }}" class="link">{{ $unread }} unread {{ $unread === 1 ? 'message' : 'messages' }}</a>.@endif</p>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="adm-card" aria-labelledby="new-title">
            <div class="flex items-center justify-between gap-4">
                <h2 id="new-title" class="adm-h2">New bookings</h2>
                <a href="{{ route('admin.bookings.index', ['status' => 'new']) }}" class="link inline-flex min-h-tap items-center">See all</a>
            </div>
            @forelse ($newBookings as $b)
                <a href="{{ route('admin.bookings.show', $b) }}" class="mt-3 block rounded-2xl border border-line p-4 hover:border-aubergine">
                    <span class="block font-semibold">{{ $b->full_name }}</span>
                    <span class="block text-sm text-muted">{{ $b->service_name }} · {{ \App\Support\Format::eventDate($b->getRawOriginal('preferred_date')) }} · {{ $b->guest_count }} {{ $b->guest_count == 1 ? 'guest' : 'guests' }}</span>
                    <span class="mt-1 block font-mono text-xs text-muted">{{ $b->reference_number }} · received {{ \App\Support\Format::dateTime($b->created_at) }}</span>
                </a>
            @empty
                <p class="mt-4 text-muted">No new bookings. Well done.</p>
            @endforelse
        </section>

        <section class="adm-card" aria-labelledby="upcoming-title">
            <h2 id="upcoming-title" class="adm-h2">Coming up (confirmed)</h2>
            @forelse ($upcoming as $b)
                <a href="{{ route('admin.bookings.show', $b) }}" class="mt-3 flex items-start justify-between gap-4 rounded-2xl border border-line p-4 hover:border-aubergine">
                    <span>
                        <span class="block font-semibold">{{ \App\Support\Format::eventDate($b->getRawOriginal('preferred_date'), true) }}</span>
                        <span class="block text-sm text-muted">{{ $b->service_name }} · {{ $b->full_name }}</span>
                    </span>
                    <span class="text-sm">{{ $b->assignedChef?->name ?? 'No chef yet' }}</span>
                </a>
            @empty
                <p class="mt-4 text-muted">No confirmed bookings coming up.</p>
            @endforelse
        </section>
    </div>

    <section class="adm-card" aria-labelledby="drafts-title">
        <h2 id="drafts-title" class="adm-h2">Waiting for approval</h2>
        <p class="mt-2 text-muted">Drafts never show on the website. Check each one with Preview, then approve it.</p>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($drafts as $label => [$count, $url])
                <li>
                    <a href="{{ $url }}" class="flex min-h-tap items-center justify-between gap-3 rounded-2xl border border-line p-4 hover:border-aubergine">
                        <span class="font-semibold">{{ $label }}</span>
                        @if ($count)
                            <span class="adm-badge bg-saffron text-aubergine">{{ $count }} draft{{ $count === 1 ? '' : 's' }}</span>
                        @else
                            <span class="text-sm text-muted">All approved</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
