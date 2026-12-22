@extends('admin.layout')

@section('title', 'Bookings')

@php
    use App\Models\Booking;
    use App\Support\Format;
    $active = collect($filters)->except('sort')->filter(fn ($v, $k) => $v !== '' && $v !== 'all')->isNotEmpty();
@endphp

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="adm-h1">Bookings</h1>
            <p class="mt-2 text-muted">
                @if ($counts['new'] ?? 0)
                    <a href="{{ route('admin.bookings.index', ['status' => 'new']) }}" class="adm-badge bg-saffron text-aubergine text-sm">{{ $counts['new'] }} new</a>
                @else
                    No new bookings.
                @endif
                {{ $counts->sum() }} in all.
            </p>
        </div>
    </div>

    {{-- Status tabs --}}
    <nav aria-label="Filter by status" class="-mx-4 overflow-x-auto px-4">
        <ul class="flex gap-2">
            @foreach (['all' => 'All'] + Booking::STATUSES as $key => $label)
                <li>
                    <a href="{{ route('admin.bookings.index', array_merge(request()->except('page', 'status'), ['status' => $key])) }}"
                       class="pill whitespace-nowrap" @if ($filters['status'] === $key) aria-current="page" @endif>
                        {{ $label }} <span class="ml-1 opacity-80">{{ $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- POST: the search text is kept in the session, never in the address. --}}
    <form method="POST" action="{{ route('admin.bookings.search') }}" class="adm-card space-y-4" role="search" aria-label="Search bookings">
        @csrf
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <div class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <x-ui.field name="q" label="Search" type="search" :value="old('q', $filters['q'])" placeholder="Reference, name, email, phone or place" :optional="false" autocomplete="off" />
            <x-ui.field name="sort" label="Order" type="select" :options="['newest' => 'Newest first', 'event' => 'By event date']" :value="$filters['sort']" placeholder="Newest first" :optional="false" />
        </div>
        <details @if ($filters['service'] || $filters['chef'] || $filters['from'] || $filters['to']) open @endif>
            <summary class="inline-flex min-h-tap cursor-pointer items-center font-semibold underline underline-offset-4">More filters</summary>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.field name="service" label="Experience" type="select" :options="$services->pluck('title', 'id')->all()" :value="$filters['service']" placeholder="All experiences" :optional="false" />
                <x-ui.field name="chef" label="Chef" type="select" :options="['none' => 'Not assigned yet'] + $chefs->pluck('name', 'id')->all()" :value="$filters['chef']" placeholder="Any chef" :optional="false" />
                <x-ui.field name="from" label="Event from" type="date" :value="$filters['from']" :optional="false" />
                <x-ui.field name="to" label="Event to" type="date" :value="$filters['to']" :optional="false" />
            </div>
        </details>
        <div class="flex flex-wrap gap-3">
            <x-ui.button type="submit" size="sm">Search</x-ui.button>
            @if ($active)
                <x-ui.button :href="route('admin.bookings.index', ['clear' => 1])" variant="secondary" size="sm">Clear</x-ui.button>
            @endif
        </div>
    </form>

    <section aria-labelledby="results-title">
        <h2 id="results-title" class="sr-only">Results</h2>
        <p class="text-sm text-muted" role="status">{{ $bookings->total() }} {{ $bookings->total() === 1 ? 'booking' : 'bookings' }}{{ $active ? ' match' : '' }}.</p>

        @if ($bookings->isEmpty())
            <div class="adm-card mt-3"><p>No bookings {{ $active ? 'match these filters' : 'yet' }}.</p></div>
        @else
            {{-- Phones: cards --}}
            <ul class="mt-3 space-y-3 md:hidden">
                @foreach ($bookings as $b)
                    <li>
                        <a href="{{ route('admin.bookings.show', $b) }}" class="block rounded-3xl border border-line bg-white p-4 hover:border-aubergine">
                            <span class="flex items-start justify-between gap-3">
                                <span class="font-semibold">{{ $b->full_name }}</span>
                                <x-admin.status :status="$b->status" />
                            </span>
                            <span class="mt-1 block text-sm">{{ $b->service_name }}</span>
                            <span class="block text-sm text-muted">{{ Format::eventDate($b->getRawOriginal('preferred_date')) }} · {{ $b->guest_count }} {{ $b->guest_count == 1 ? 'guest' : 'guests' }} · {{ $b->assignedChef?->name ?? 'No chef' }}</span>
                            <span class="mt-1 block font-mono text-xs text-muted">{{ $b->reference_number }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            {{-- Larger screens: table --}}
            <div class="adm-card mt-3 hidden overflow-x-auto p-0 sm:p-0 md:block">
                <table class="adm-table">
                    <thead>
                        <tr><th scope="col">Guest</th><th scope="col">Experience</th><th scope="col">Event date</th><th scope="col">Guests</th><th scope="col">Chef</th><th scope="col">Status</th><th scope="col">Received</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $b)
                            <tr class="hover:bg-light">
                                <td>
                                    <a href="{{ route('admin.bookings.show', $b) }}" class="font-semibold underline-offset-4 hover:underline">{{ $b->full_name }}</a>
                                    <span class="block font-mono text-xs text-muted">{{ $b->reference_number }}</span>
                                </td>
                                <td>{{ $b->service_name }}</td>
                                <td class="whitespace-nowrap">{{ Format::eventDate($b->getRawOriginal('preferred_date')) }}</td>
                                <td>{{ $b->guest_count }}</td>
                                <td>{{ $b->assignedChef?->name ?? '—' }}</td>
                                <td><x-admin.status :status="$b->status" /></td>
                                <td class="whitespace-nowrap text-muted">{{ Format::date($b->created_at) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $bookings->links('admin.partials.pagination') }}</div>
        @endif
    </section>

    <form method="POST" action="{{ route('admin.bookings.export') }}" class="adm-card space-y-4" aria-labelledby="export-title">
        @csrf
        <h2 id="export-title" class="adm-h2">Download as a spreadsheet (CSV)</h2>
        <p class="text-muted">Downloads the bookings shown above (all pages). Each download is recorded.</p>
        {{-- The search text comes from the session; only choice filters are sent. --}}
        @foreach (collect($filters)->except('q') as $k => $v)
            @if ($v !== '' && $v !== 'all')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
        @endforeach
        <label class="adm-check" for="include_allergies">
            <input type="checkbox" id="include_allergies" name="include_allergies" value="1">
            <span><span class="font-semibold">Include allergies</span><span class="block text-sm text-muted">Health information. Only include it if the person receiving the file needs it, and delete the file when done.</span></span>
        </label>
        <x-ui.button type="submit" variant="secondary" size="sm">Download CSV</x-ui.button>
    </form>
@endsection
