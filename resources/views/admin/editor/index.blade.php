@extends('admin.layout')

@section('title', $t['plural'])

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="adm-h1">{{ $t['plural'] }}</h1>
            <p class="mt-2 text-muted">Only approved {{ strtolower($t['plural']) }} show on the website.
                {{ $items->where('status', 'approved')->count() }} approved, {{ $items->where('status', '!=', 'approved')->count() }} draft.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <x-ui.button :href="$t['preview']" variant="secondary" size="sm" target="_blank" rel="noopener">Preview with drafts<span class="sr-only"> (opens in a new tab)</span></x-ui.button>
            <x-ui.button :href="route('admin.' . $t['route'] . '.create')" size="sm">Add a {{ $t['label'] }}</x-ui.button>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="adm-card"><p>None yet.</p></div>
    @else
        <ul class="space-y-3">
            @foreach ($items as $item)
                <li class="flex flex-col gap-3 rounded-3xl border border-line bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <x-admin.state :approved="$item->status === 'approved' && ! ($type === 'faqs' && blank($item->answer))" />
                            <span class="font-semibold">{{ $item->{$t['title']} }}</span>
                        </p>
                        <p class="mt-1 text-sm text-muted">
                            @switch($type)
                                @case('dishes') {{ $item->regionLabel() ?? 'No region' }} · {{ $item->hasPhoto() ? 'Has a photo' : 'No photo yet' }} @break
                                @case('menus') {{ count($item->courses ?? []) }} {{ count($item->courses ?? []) === 1 ? 'course' : 'courses' }}{{ $item->service ? ' · ' . $item->service->title : '' }} @break
                                @case('faqs') {{ filled($item->answer) ? \Illuminate\Support\Str::limit($item->answer, 90) : 'No answer yet' }} @break
                            @endswitch
                        </p>
                    </div>
                    <a href="{{ route('admin.' . $t['route'] . '.edit', $item->id) }}" class="btn-secondary btn-sm shrink-0">Edit<span class="sr-only"> {{ $item->{$t['title']} }}</span></a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
