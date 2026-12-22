@extends('admin.layout')

@section('title', 'Messages')

@section('content')
    <div>
        <h1 class="adm-h1">Messages</h1>
        <p class="mt-2 text-muted">Sent through the Contact page.</p>
    </div>

    @if ($enquiries->isEmpty())
        <div class="adm-card"><p>No messages yet.</p></div>
    @else
        <ul class="space-y-4">
            @foreach ($enquiries as $enquiry)
                <li class="adm-card space-y-3 {{ $enquiry->is_read ? '' : 'border-2 border-saffron' }}">
                    <div class="flex flex-wrap items-center gap-2">
                        @unless ($enquiry->is_read)<span class="adm-badge bg-saffron text-aubergine">Unread</span>@endunless
                        <h2 class="font-display text-xl">{{ $enquiry->subject }}</h2>
                    </div>
                    <p class="text-sm text-muted">{{ $enquiry->full_name }} · {{ \App\Support\Format::dateTime($enquiry->created_at) }}</p>
                    <p class="whitespace-pre-line">{{ $enquiry->message }}</p>
                    <div class="flex flex-wrap gap-2">
                        @if ($enquiry->email)
                            <a href="mailto:{{ $enquiry->email }}?subject={{ rawurlencode('Re: ' . $enquiry->subject) }}" class="btn-secondary btn-sm break-all">Email {{ $enquiry->email }}</a>
                        @endif
                        @if ($enquiry->phone)
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $enquiry->phone) }}" class="btn-secondary btn-sm">Call {{ $enquiry->phone }}</a>
                        @endif
                        <form method="POST" action="{{ route('admin.enquiries.toggle', $enquiry) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn-secondary btn-sm">{{ $enquiry->is_read ? 'Mark as unread' : 'Mark as read' }}</button>
                        </form>
                        <x-admin.confirm-delete :action="route('admin.enquiries.destroy', $enquiry)" label="Delete" />
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $enquiries->links('admin.partials.pagination') }}
    @endif
@endsection
