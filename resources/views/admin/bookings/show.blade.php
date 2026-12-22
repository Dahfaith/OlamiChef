@extends('admin.layout')

@section('title', 'Review Booking ' . $booking->reference_number)

@section('content')
<div class="flex items-center justify-between border-b border-slate-200 pb-5">
    <div>
        <p class="font-mono text-xs text-[#F26422]">{{ $booking->reference_number }}</p>
        <h1 class="text-3xl font-bold">{{ $booking->full_name }}</h1>
    </div>
    <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-slate-600 hover:text-black">← Back to Bookings</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    <div class="lg:col-span-7 space-y-6">
        {{-- Allergies stand apart from dietary preferences, so they are never missed. --}}
        @if (filled($booking->allergies))
            <div class="rounded-2xl border-2 border-red-600 bg-red-50 p-5 text-red-900" role="note" aria-labelledby="allergy-title">
                <p id="allergy-title" class="flex items-center gap-2 text-sm font-bold uppercase tracking-wider">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.5 2.6a1.7 1.7 0 0 1 3 0l6.3 11.6A1.7 1.7 0 0 1 16.3 17H3.7a1.7 1.7 0 0 1-1.5-2.6L8.5 2.6ZM10 7a1 1 0 0 0-1 1v3a1 1 0 1 0 2 0V8a1 1 0 0 0-1-1Zm0 8a1.2 1.2 0 1 0 0-2.4 1.2 1.2 0 0 0 0 2.4Z" clip-rule="evenodd"/></svg>
                    Allergies
                </p>
                <p class="mt-2 whitespace-pre-line text-base font-semibold">{{ $booking->allergies }}</p>
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-600">
                <span class="font-semibold">Allergies:</span> none given{{ $booking->privacy_consented_at ? '' : ' (this enquiry was made before the form asked about allergies separately; check dietary requirements)' }}.
            </div>
        @endif
        <div class="bg-white rounded-2xl border border-slate-200 p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><span class="text-xs uppercase text-slate-500 block">Email</span>{{ $booking->email }}</div>
            <div><span class="text-xs uppercase text-slate-500 block">Phone</span>{{ $booking->phone_country_code }} {{ $booking->phone_number }}</div>
            {{-- Every answer from the booking form, worded for its experience; times as the guest entered them. --}}
            @foreach (collect(\App\Support\BookingForm::bookingSummary($booking, skip: ['allergies']))->except(4) as $rows)
                @foreach ($rows as [$label, $value])
                    <div @class(['sm:col-span-2' => mb_strlen($value) > 40])><span class="text-xs uppercase text-slate-500 block">{{ $label }}</span><span class="whitespace-pre-line">{{ $value }}</span></div>
                @endforeach
            @endforeach
            @if ($booking->privacy_consented_at)
                <div><span class="text-xs uppercase text-slate-500 block">Privacy consent</span>{{ \App\Support\Format::dateTime($booking->privacy_consented_at) }}</div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h2 class="text-lg font-bold">Booking History &amp; Internal Notes</h2>
            @forelse($booking->notes as $note)
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <div class="flex justify-between text-slate-500">
                        <span>{{ $note->author_email }}</span>
                        <span>{{ $note->created_at->format('Y-m-d H:i') }}</span>
                    </div>
                    @if($note->status_change_to)
                        <p class="font-mono text-[#F26422]">Status: {{ $note->status_change_from }} → {{ $note->status_change_to }}</p>
                    @endif
                    <p class="text-sm text-slate-800">{{ $note->note }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-500">No internal notes recorded yet.</p>
            @endforelse
        </div>
    </div>

    <div class="lg:col-span-5">
        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            @csrf
            @method('PATCH')
            <h2 class="text-lg font-bold">Owner Review &amp; Assignment</h2>

            <div>
                <label class="block text-xs uppercase text-slate-500 mb-1.5">Booking Status</label>
                <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    @foreach(\App\Models\Booking::STATUSES as $key => $label)
                        <option value="{{ $key }}" {{ $booking->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs uppercase text-slate-500 mb-1.5">Assign Chef Manually</label>
                <select name="assigned_chef_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                    <option value="">Unassigned</option>
                    @foreach($chefs as $chef)
                        <option value="{{ $chef->id }}" {{ $booking->assigned_chef_id === $chef->id ? 'selected' : '' }}>{{ $chef->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs uppercase text-slate-500 mb-1.5">Internal Administrative Note</label>
                <textarea name="note" rows="3" placeholder="Add review or chef assignment note..." class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
            </div>

            <button type="submit" class="w-full py-3 rounded-full bg-[#F26422] text-white text-sm font-semibold hover:bg-[#FF7E42]">
                Save &amp; Notify Client (if status changed)
            </button>
        </form>
    </div>
</div>
@endsection
