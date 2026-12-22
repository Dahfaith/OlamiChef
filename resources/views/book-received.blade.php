{{--
    Booking confirmation. Shown only to the browser session that sent the
    enquiry (nothing identifying is in the URL). No email provider is
    connected yet, so it never says "check your email": it gives the
    reference, a Copy button and the tracking link.
--}}
@extends('layouts.site')

@php use App\Support\BookingForm; @endphp

@section('title', 'Enquiry received · Olami Chef Collective')
@section('no_whatsapp', '1')

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-ui.page-header tone="saffron" title="Enquiry received" size="lg">
        <x-slot:intro>
            Thank you{{ filled($conf['first_name']) ? ', ' . $conf['first_name'] : '' }}.
            This is an enquiry, not yet a booking: we’ll review it and contact you to confirm.
        </x-slot:intro>
    </x-ui.page-header>

    <x-ui.section tone="light" labelledby="reference-title">
        <div class="grid gap-12 lg:grid-cols-2 lg:gap-20">
            <div class="tone-aubergine self-start p-6 sm:p-12">
                <h2 id="reference-title" class="text-sm text-muted-on-dark">Your reference</h2>
                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-3">
                    {{-- Instrument Sans, one line: letters and numbers stay clear. --}}
                    <p class="whitespace-nowrap font-sans text-[1.75rem] font-semibold leading-tight tracking-wide tabular-nums sm:text-4xl" data-reference>{{ $conf['reference_number'] }}</p>
                    <button type="button" class="btn-ghost-on-dark btn-sm [&[hidden]]:hidden" data-copy="{{ $conf['reference_number'] }}" aria-describedby="copy-status" hidden>
                        <span data-label>Copy</span><span class="sr-only"> reference</span>
                    </button>
                    <span id="copy-status" class="sr-only" role="status"></span>
                </div>
                <p class="mt-6 text-lead text-muted-on-dark">Keep this reference. With it and your email address you can check your enquiry at any time.</p>
                <x-ui.button :href="BookingForm::url('track')" variant="on-dark" class="mt-8">Track this enquiry</x-ui.button>
            </div>

            <div>
                @if (! empty($conf['summary']))
                    <h2 class="text-display-sm">What you sent</h2>
                    <dl class="mt-8 divide-y divide-line border-y border-line">
                        @foreach ($conf['summary'] as $rows)
                            @foreach ($rows as [$label, $value])
                                <div class="flex flex-wrap justify-between gap-x-6 gap-y-1 py-4">
                                    <dt class="text-muted">{{ $label }}</dt>
                                    <dd class="font-semibold">{{ $value }}</dd>
                                </div>
                            @endforeach
                        @endforeach
                    </dl>
                @endif
                <div class="mt-8 space-y-1">
                    <x-ui.whatsapp-link page="the booking confirmation page">Questions in the meantime? Message us on WhatsApp</x-ui.whatsapp-link>
                    <a href="{{ route('home') }}" class="link inline-flex min-h-tap items-center">Back to the homepage</a>
                </div>
            </div>
        </div>
    </x-ui.section>
@endsection
