@extends('admin.layout')

@section('title', 'Overview')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-200 pb-5">
    <div>
        <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Dashboard</p>
        <h1 class="text-3xl font-bold">Overview</h1>
    </div>
    <a href="{{ route('admin.bookings.index') }}" class="px-5 py-2.5 rounded-full bg-[#F26422] text-white text-xs font-semibold w-fit">
        Manage Bookings →
    </a>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <p class="text-xs uppercase tracking-wider text-slate-500">Total Requests</p>
        <p class="text-3xl font-bold mt-2">{{ $totalCount }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <p class="text-xs uppercase tracking-wider text-slate-500">Pending / Review</p>
        <p class="text-3xl font-bold mt-2 text-amber-600">{{ $pendingCount }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <p class="text-xs uppercase tracking-wider text-slate-500">Approved Bookings</p>
        <p class="text-3xl font-bold mt-2 text-emerald-600">{{ $approvedCount }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <p class="text-xs uppercase tracking-wider text-slate-500">Declined Requests</p>
        <p class="text-3xl font-bold mt-2 text-rose-600">{{ $declinedCount }}</p>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-lg font-bold">Recent Booking Activity</h2>
        <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-[#F26422]">View All →</a>
    </div>
    @if($recentBookings->isEmpty())
        <div class="p-10 text-center text-sm text-slate-500">No booking requests submitted yet.</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3">Client</th>
                        <th class="px-5 py-3">Experience</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentBookings as $b)
                        <tr>
                            <td class="px-5 py-3.5 font-mono text-xs">{{ $b->reference_number }}</td>
                            <td class="px-5 py-3.5">{{ $b->full_name }}</td>
                            <td class="px-5 py-3.5">{{ $b->service_name }}</td>
                            <td class="px-5 py-3.5">{{ $b->preferred_date }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100">
                                    {{ \App\Models\Booking::STATUSES[$b->status] ?? $b->status }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
