@extends('admin.layout')

@section('title', 'Booking ' . $booking->reference_number)

@php
    use App\Models\Booking;
    use App\Support\BookingForm;
    use App\Support\Format;

    $national = ltrim(preg_replace('/\D+/', '', (string) $booking->phone_number), '0');
    $intl = preg_replace('/\D+/', '', (string) $booking->phone_country_code) . $national;
    $tel = $national !== '' ? '+' . $intl : null;
    $firstName = \Illuminate\Support\Str::before((string) $booking->full_name, ' ');
    $wa = $tel ? 'https://wa.me/' . $intl . '?text=' . rawurlencode("Hi {$firstName}, this is Olami Chef Collective about your enquiry {$booking->reference_number}.") : null;
    $mail = filled($booking->email)
        ? 'mailto:' . $booking->email . '?subject=' . rawurlencode("Your Olami enquiry {$booking->reference_number}")
        : null;
    $answer = $booking->has_allergies;
@endphp

@section('content')
    <div>
        <a href="{{ route('admin.bookings.index') }}" class="link inline-flex min-h-tap items-center">← All bookings</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="adm-h1">{{ $booking->full_name }}</h1>
            <x-admin.status :status="$booking->status" class="text-sm" />
        </div>
        <p class="mt-2 font-mono text-sm text-muted">{{ $booking->reference_number }} · received {{ Format::dateTime($booking->created_at) }}</p>
    </div>

    @if ($booking->isAnonymised())
        <div class="rounded-2xl border-l-4 border-aubergine bg-white p-4">Guest details were removed on {{ Format::dateTime($booking->anonymised_at) }}.</div>
    @else
        {{-- Tap to call, email or WhatsApp --}}
        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-3" aria-label="Contact the guest">
            @if ($tel)<li><a href="tel:{{ $tel }}" class="btn-primary w-full">Call {{ $booking->phone_country_code }} {{ $booking->phone_number }}</a></li>@endif
            @if ($wa)<li><a href="{{ $wa }}" class="btn-secondary w-full" target="_blank" rel="noopener">WhatsApp<span class="sr-only"> (opens WhatsApp)</span></a></li>@endif
            @if ($mail)<li><a href="{{ $mail }}" class="btn-secondary w-full break-all">Email {{ $booking->email }}</a></li>@endif
        </ul>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0 space-y-6">
            {{-- Allergies stand apart from dietary preferences, so they are never missed. --}}
            @if ($answer === 'yes' || ($answer === null && filled($booking->allergies)))
                <div class="rounded-3xl border-4 border-ember bg-white p-5 sm:p-6" role="note" aria-labelledby="allergy-title">
                    <p id="allergy-title" class="flex items-center gap-2 font-display text-2xl text-ember">
                        <svg class="h-6 w-6 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.5 2.6a1.7 1.7 0 0 1 3 0l6.3 11.6A1.7 1.7 0 0 1 16.3 17H3.7a1.7 1.7 0 0 1-1.5-2.6L8.5 2.6ZM10 7a1 1 0 0 0-1 1v3a1 1 0 1 0 2 0V8a1 1 0 0 0-1-1Zm0 8a1.2 1.2 0 1 0 0-2.4 1.2 1.2 0 0 0 0 2.4Z" clip-rule="evenodd"/></svg>
                        Allergies
                    </p>
                    <p class="mt-3 whitespace-pre-line text-lg font-semibold">{{ $booking->allergies }}</p>
                    <p class="mt-2 text-sm text-muted">Tell the chef before any menu is planned.@if ($answer === null) The guest was not asked the yes/no question (older form).@endif</p>
                </div>
            @elseif ($answer === 'no')
                <div class="rounded-3xl border border-line bg-white p-5" aria-labelledby="allergy-title">
                    <p id="allergy-title"><span class="font-semibold">Allergies:</span> Guest said none.</p>
                </div>
            @else
                <div class="rounded-3xl border-2 border-saffron bg-white p-5" aria-labelledby="allergy-title">
                    <p id="allergy-title"><span class="font-semibold">Allergies:</span> Not asked.</p>
                    <p class="mt-1 text-sm text-muted">This booking was made before the form asked about allergies. Ask the guest before planning a menu.</p>
                </div>
            @endif

            <section class="adm-card" aria-labelledby="answers-title">
                <h2 id="answers-title" class="adm-h2">What the guest sent</h2>
                @foreach (BookingForm::bookingSummary($booking, skip: ['allergies']) as $step => $rows)
                    @continue($step === 4)
                    <h3 class="mt-6 text-sm font-semibold uppercase tracking-wider text-muted">{{ BookingForm::stepName($step, ['service_slug' => $booking->service?->slug]) }}</h3>
                    <dl class="mt-2 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                        @foreach ($rows as [$label, $value])
                            <div @class(['sm:col-span-2' => mb_strlen($value) > 40])>
                                <dt class="text-sm text-muted">{{ $label }}</dt>
                                <dd class="whitespace-pre-line font-semibold">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endforeach
                <dl class="mt-6 grid gap-x-6 gap-y-3 border-t border-line pt-5 sm:grid-cols-2">
                    <div><dt class="text-sm text-muted">Email</dt><dd class="break-all font-semibold">{{ $booking->email ?: '—' }}</dd></div>
                    <div><dt class="text-sm text-muted">Phone</dt><dd class="font-semibold">{{ trim($booking->phone_country_code . ' ' . $booking->phone_number) ?: '—' }}</dd></div>
                    @if ($booking->preferredChef)
                        <div><dt class="text-sm text-muted">Chef the guest asked for</dt><dd class="font-semibold">{{ $booking->preferredChef->name }}</dd></div>
                    @endif
                    @if ($booking->privacy_consented_at)
                        <div><dt class="text-sm text-muted">Agreed to the use of their details</dt><dd class="font-semibold">{{ Format::dateTime($booking->privacy_consented_at) }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="adm-card" aria-labelledby="history-title">
                <h2 id="history-title" class="adm-h2">Notes and history</h2>
                <ol class="mt-4 space-y-3">
                    @forelse ($booking->notes as $note)
                        <li class="rounded-2xl bg-light p-4">
                            <p class="flex flex-wrap justify-between gap-2 text-sm text-muted">
                                <span>{{ $note->author_email }}</span>
                                <time datetime="{{ $note->created_at->toIso8601String() }}">{{ Format::dateTime($note->created_at) }}</time>
                            </p>
                            @if ($note->status_change_to)
                                <p class="mt-1 text-sm font-semibold">{{ Booking::statusLabel($note->status_change_from) }} → {{ Booking::statusLabel($note->status_change_to) }}</p>
                            @endif
                            <p class="mt-1 whitespace-pre-line">{{ $note->note }}</p>
                        </li>
                    @empty
                        <li class="text-muted">No notes yet.</li>
                    @endforelse
                </ol>
            </section>
        </div>

        <aside class="space-y-6">
            <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="adm-card space-y-5" data-once aria-labelledby="manage-title">
                @csrf
                @method('PATCH')
                <h2 id="manage-title" class="adm-h2">Update</h2>
                <x-ui.field name="status" label="Status" type="select" required :options="Booking::STATUSES" :value="Booking::OLD_STATUSES[$booking->status] ?? $booking->status" placeholder="Choose a status" />
                <x-ui.field name="assigned_chef_id" label="Assigned chef" type="select" :options="$chefs->mapWithKeys(fn ($c) => [$c->id => $c->name . ($c->is_published ? '' : ' (draft)')])->all()" :value="$booking->assigned_chef_id" placeholder="Not assigned" :optional="false" />
                <x-ui.field name="note" label="Add a note" type="textarea" hint="Only the team sees notes." />
                @if ($emailOn)
                    <label class="adm-check" for="notify">
                        <input type="checkbox" id="notify" name="notify" value="1">
                        <span>Email the guest if the status changes</span>
                    </label>
                    <x-ui.button type="submit" class="w-full" data-busy-label="Saving…"><span data-label>Save</span></x-ui.button>
                @else
                    <x-ui.button type="submit" class="w-full" data-busy-label="Saving…"><span data-label>Save</span></x-ui.button>
                    <p class="text-sm text-muted">Email is off, so the guest is not emailed. Let them know by phone or WhatsApp.</p>
                @endif
            </form>

            <section class="adm-card space-y-4" aria-labelledby="remove-title">
                <h2 id="remove-title" class="adm-h2">Remove details</h2>
                @unless ($booking->isAnonymised())
                    <details>
                        <summary class="btn-secondary btn-sm cursor-pointer list-none [&::-webkit-details-marker]:hidden">Anonymise…</summary>
                        <form method="POST" action="{{ route('admin.bookings.anonymise', $booking) }}" class="mt-3 space-y-3" data-once>
                            @csrf
                            <p class="text-sm">Removes the guest’s name, email, phone, address, dietary and allergy details, and the words of every note. The booking stays in your counts.</p>
                            <x-ui.field name="confirm_reference" id="anon-ref" label="Type the reference to confirm" :hint="$booking->reference_number" autocomplete="off" required :error="$errors->anonymise->first('confirm_reference')" />
                            <label class="adm-check" for="anon-ok"><input type="checkbox" id="anon-ok" name="understood" value="1" required><span>I understand this can’t be undone.</span></label>
                            <button type="submit" class="btn-danger btn-sm">Anonymise this booking</button>
                        </form>
                    </details>
                @endunless
                <details>
                    <summary class="btn-danger btn-sm cursor-pointer list-none [&::-webkit-details-marker]:hidden">Delete…</summary>
                    <form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" class="mt-3 space-y-3" data-once>
                        @csrf
                        @method('DELETE')
                        <p class="text-sm">Deletes the booking and its notes for good. It disappears from your counts.</p>
                        <x-ui.field name="confirm_reference" id="del-ref" label="Type the reference to confirm" :hint="$booking->reference_number" autocomplete="off" required :error="$errors->delete->first('confirm_reference')" />
                        <label class="adm-check" for="del-ok"><input type="checkbox" id="del-ok" name="understood" value="1" required><span>I understand this can’t be undone.</span></label>
                        <button type="submit" class="btn-danger btn-sm">Delete this booking</button>
                    </form>
                </details>
            </section>
        </aside>
    </div>
@endsection
