@extends('admin.layout')

@section('title', 'Booking Management')

@section('content')
<div class="border-b border-slate-200 pb-5">
    <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Enquiry Workflow</p>
    <h1 class="text-3xl font-bold">Booking Management</h1>
</div>

<form method="GET" action="{{ route('admin.bookings.index') }}" class="flex flex-wrap gap-3 items-center justify-between">
    <input type="text" name="search" value="{{ $search }}" placeholder="Search reference, name, email, location..." class="w-full sm:w-80 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
    <div class="flex flex-wrap gap-2">
        <select name="status" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Statuses</option>
            @foreach(\App\Models\Booking::STATUSES as $key => $label)
                <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#18181B] text-white text-xs font-semibold">Filter</button>
        <a href="{{ route('admin.bookings.export', ['status' => $status, 'search' => $search]) }}" class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-800 text-xs font-semibold hover:border-[#F26422]">Export CSV</a>
    </div>
</form>

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    @if($bookings->isEmpty())
        <div class="p-12 text-center text-sm text-slate-500">No booking requests found.</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Client</th>
                        <th class="px-5 py-3">Service</th>
                        <th class="px-5 py-3">Date &amp; Location</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($bookings as $booking)
                        <tr>
                            <td class="px-5 py-4 font-mono text-xs">{{ $booking->reference_number }}</td>
                            <td class="px-5 py-4">
                                <div class="font-semibold">{{ $booking->full_name }}</div>
                                <div class="text-xs text-slate-500">{{ $booking->email }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div>{{ $booking->service_name }}</div>
                                <div class="text-xs text-slate-500">{{ $booking->guest_count }} guests</div>
                            </td>
                            <td class="px-5 py-4">
                                <div>{{ \App\Support\Format::eventDate($booking->preferred_date) }}{{ $booking->end_date ? " to " . \App\Support\Format::eventDate($booking->end_date) : "" }}{{ filled($booking->preferred_time) ? " · " . \App\Support\Format::eventTime($booking->preferred_time) : "" }}</div>
                                <div class="text-xs text-slate-500">{{ $booking->event_location }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100">
                                    {{ \App\Models\Booking::STATUSES[$booking->status] ?? $booking->status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="px-4 py-1.5 rounded-full border border-slate-300 text-xs font-semibold hover:border-[#F26422] hover:text-[#F26422]">
                                    Review
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200">{{ $bookings->links() }}</div>
    @endif
</div>
@endsection
