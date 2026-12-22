@extends('admin.layout')

@section('title', 'Chefs')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="adm-h1">Chefs</h1>
            <p class="mt-2 text-muted">Only approved chefs show on the website. Use real chefs only, with their agreement.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <x-ui.button :href="route('chefs.index', ['preview' => 1])" variant="secondary" size="sm" target="_blank" rel="noopener">Preview with drafts<span class="sr-only"> (opens in a new tab)</span></x-ui.button>
            <x-ui.button :href="route('admin.chefs.create')" size="sm">Add a chef</x-ui.button>
        </div>
    </div>

    @if ($chefs->isEmpty())
        <div class="adm-card"><p>No chefs yet.</p></div>
    @else
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($chefs as $chef)
                <li class="flex items-center gap-4 rounded-3xl border border-line bg-white p-4">
                    @if ($chef->photo_url)
                        <img src="{{ $chef->photo_url }}" alt="" class="h-20 w-16 shrink-0 rounded-t-full object-cover">
                    @else
                        <span class="flex h-20 w-16 shrink-0 items-center justify-center rounded-t-full bg-blush-soft text-xs text-muted">No photo</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <x-admin.state :approved="$chef->is_published" />
                        <p class="mt-1 font-semibold">{{ $chef->name }}</p>
                        <p class="text-sm text-muted">{{ $chef->title }}</p>
                    </div>
                    <a href="{{ route('admin.chefs.edit', $chef) }}" class="btn-secondary btn-sm shrink-0">Edit<span class="sr-only"> {{ $chef->name }}</span></a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
