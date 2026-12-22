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
        <div class="bg-white rounded-2xl border border-slate-200 p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><span class="text-xs uppercase text-slate-500 block">Email</span>{{ $booking->email }}</div>
            <div><span class="text-xs uppercase text-slate-500 block">Phone</span>{{ $booking->phone_country_code }} {{ $booking->phone_number }}</div>
            <div><span class="text-xs uppercase text-slate-500 block">Experience</span>{{ $booking->service_name }}</div>
            <div><span class="text-xs uppercase text-slate-500 block">Date &amp; Time</span>{{ $booking->preferred_date }} at {{ $booking->preferred_time }}</div>
            <div><span class="text-xs uppercase text-slate-500 block">Location</span>{{ $booking->event_location }}</div>
            <div><span class="text-xs uppercase text-slate-500 block">Guests</span>{{ $booking->guest_count }}</div>
            <div class="sm:col-span-2"><span class="text-xs uppercase text-slate-500 block">Cuisine Preferences</span>{{ $booking->cuisine_preferences ?: 'None specified' }}</div>
            <div class="sm:col-span-2"><span class="text-xs uppercase text-slate-500 block">Dietary Requirements</span>{{ $booking->dietary_requirements ?: 'None specified' }}</div>
            <div class="sm:col-span-2"><span class="text-xs uppercase text-slate-500 block">Special Requests</span>{{ $booking->special_requests ?: 'None' }}</div>
            <div class="sm:col-span-2"><span class="text-xs uppercase text-slate-500 block">Additional Info</span>{{ $booking->additional_info ?: 'None' }}</div>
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
