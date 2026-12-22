@extends('admin.layout')

@section('title', 'Experiences')

@section('content')
    <div>
        <h1 class="adm-h1">Experiences</h1>
        <p class="mt-2 text-muted">The eight experiences on the website. “Who it suits” stays hidden until you approve it.</p>
    </div>

    @foreach ($services as $service)
        <details class="adm-card group" @if (old('_service') == $service->id) open @endif>
            <summary class="flex min-h-tap cursor-pointer list-none items-center justify-between gap-4 [&::-webkit-details-marker]:hidden">
                <span>
                    <span class="block font-display text-xl">{{ $service->title }}</span>
                    <span class="mt-1 flex flex-wrap gap-2 text-sm">
                        @unless ($service->is_published)<span class="adm-badge bg-light ring-1 ring-inset ring-aubergine/30">Hidden</span>@endunless
                        @if (filled($service->suits))
                            <span class="adm-badge {{ $service->suits_approved ? 'bg-aubergine text-light' : 'bg-saffron text-aubergine' }}">Who it suits: {{ $service->suits_approved ? 'Approved' : 'Draft' }}</span>
                        @endif
                    </span>
                </span>
                <span class="btn-secondary btn-sm shrink-0"><span class="group-open:hidden">Edit</span><span class="hidden group-open:inline">Close</span></span>
            </summary>
            <form method="POST" action="{{ route('admin.services.update', $service) }}" enctype="multipart/form-data" class="mt-6 space-y-6" data-once>
                @csrf
                @method('PATCH')
                <input type="hidden" name="_service" value="{{ $service->id }}">
                <x-ui.field name="title" :id="'title-' . $service->id" label="Name" required :value="$service->title" />
                <x-ui.field name="subtitle" :id="'subtitle-' . $service->id" label="Short line" :value="$service->subtitle" />
                <x-ui.field name="description" :id="'description-' . $service->id" label="Description" type="textarea" required :value="$service->description" rows="5" />
                <x-ui.field name="suits" :id="'suits-' . $service->id" label="Who it suits" type="textarea" :value="$service->suits" />
                <label class="adm-check" for="suits-ok-{{ $service->id }}">
                    <input type="checkbox" id="suits-ok-{{ $service->id }}" name="suits_approved" value="1" @checked($service->suits_approved)>
                    <span><span class="font-semibold">Approve “Who it suits”</span><span class="block text-sm text-muted">Shows it on the experience page.</span></span>
                </label>
                <x-ui.field name="image" :id="'image-' . $service->id" label="Photo" type="file" accept="image/jpeg,image/png,image/webp"
                    hint="Optional. A real Olami photo; it is compressed and location data is removed." />
                <label class="adm-check" for="pub-{{ $service->id }}">
                    <input type="checkbox" id="pub-{{ $service->id }}" name="is_published" value="1" @checked($service->is_published)>
                    <span>Show this experience on the website</span>
                </label>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <x-ui.button type="submit" data-busy-label="Saving…"><span data-label>Save</span></x-ui.button>
                    <x-ui.button :href="route('experiences.show', [$service->slug, 'preview' => 1])" variant="secondary" target="_blank" rel="noopener">Preview<span class="sr-only"> (opens in a new tab)</span></x-ui.button>
                </div>
            </form>
        </details>
    @endforeach
@endsection
