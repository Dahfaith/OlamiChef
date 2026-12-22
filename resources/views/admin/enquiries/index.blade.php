@extends('admin.layout')

@section('title', 'Contact Enquiries')

@section('content')
<div class="border-b border-slate-200 pb-5">
    <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Private Concierge</p>
    <h1 class="text-3xl font-bold">Contact Enquiries Inbox</h1>
</div>

<div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
    @forelse($enquiries as $enquiry)
        <div class="p-6 flex flex-col sm:flex-row sm:items-start justify-between gap-4 {{ $enquiry->is_read ? 'opacity-75' : '' }}">
            <div class="space-y-2 max-w-3xl">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $enquiry->is_read ? 'bg-slate-100 text-slate-600' : 'bg-[#F26422]/15 text-[#F26422]' }}">
                        {{ $enquiry->is_read ? 'Read' : 'New' }}
                    </span>
                    <h2 class="font-bold text-base">{{ $enquiry->subject }}</h2>
                    <span class="text-xs text-slate-400">{{ $enquiry->created_at->format('Y-m-d H:i') }}</span>
                </div>
                <p class="text-xs text-slate-600">
                    From: <strong>{{ $enquiry->full_name }}</strong> ({{ $enquiry->email }})
                    @if($enquiry->phone) · {{ $enquiry->phone }} @endif
                </p>
                <p class="text-sm text-slate-800 whitespace-pre-line">{{ $enquiry->message }}</p>
            </div>

            <div class="flex items-center gap-3 text-xs shrink-0">
                <form method="POST" action="{{ route('admin.enquiries.toggle', $enquiry) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="px-3.5 py-1.5 rounded-full border border-slate-300 font-semibold hover:border-[#F26422]">
                        {{ $enquiry->is_read ? 'Mark Unread' : 'Mark Read' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.enquiries.destroy', $enquiry) }}" onsubmit="return confirm('Delete this enquiry?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-rose-600 font-semibold">Delete</button>
                </form>
            </div>
        </div>
    @empty
        <div class="p-12 text-center text-sm text-slate-500">No contact enquiries received yet.</div>
    @endforelse
</div>

<div>{{ $enquiries->links() }}</div>
@endsection
