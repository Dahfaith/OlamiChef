@extends('admin.layout')

@php $isNew = ! $chef->exists; @endphp

@section('title', $isNew ? 'Add a chef' : 'Edit ' . $chef->name)

@section('content')
    <div>
        <a href="{{ route('admin.chefs.index') }}" class="link inline-flex min-h-tap items-center">← Chefs</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="adm-h1">{{ $isNew ? 'Add a chef' : $chef->name }}</h1>
            @unless ($isNew)<x-admin.state :approved="$chef->is_published" />@endunless
        </div>
    </div>

    <form method="POST" action="{{ $isNew ? route('admin.chefs.store') : route('admin.chefs.update', $chef) }}" enctype="multipart/form-data" class="adm-card max-w-3xl space-y-6" data-once>
        @csrf
        @unless ($isNew) @method('PATCH') @endunless

        <div class="grid gap-6 sm:grid-cols-2">
            <x-ui.field name="name" label="Name" required :value="$chef->name" />
            <x-ui.field name="title" label="Role" required :value="$chef->title" hint="e.g. Head chef" />
        </div>
        <x-ui.field name="bio" label="About" type="textarea" required :value="$chef->bio" rows="6" />
        <x-ui.field name="background" label="Training and background" type="textarea" :value="$chef->background" />
        <div class="grid gap-6 sm:grid-cols-2">
            <x-ui.field name="specialties" label="Specialities" :value="implode(', ', $chef->specialties ?? [])" hint="Separate with commas." />
            <x-ui.field name="cuisine_expertise" label="Cuisines" :value="implode(', ', $chef->cuisine_expertise ?? [])" hint="Separate with commas. Used for the filter on the Chefs page." />
            <x-ui.field name="experience_years" label="Years of experience" type="number" min="0" max="70" :value="$chef->experience_years" />
            <x-ui.field name="region" label="Region" type="select" :options="config('olami.regions')" :value="$chef->region" placeholder="No region" />
            <x-ui.field name="display_order" label="Order on the page" type="number" min="0" :value="$chef->display_order" hint="Lower numbers come first." />
        </div>

        @if ($chef->photo_url)
            <img src="{{ $chef->photo_url }}" alt="Current photo of {{ $chef->name }}" class="h-48 w-40 rounded-t-full object-cover">
        @endif
        <x-ui.field name="photo" label="Portrait" type="file" accept="image/jpeg,image/png,image/webp"
            hint="A real photo of this chef, used with their agreement. It is compressed and location data is removed." />

        <label class="adm-check" for="is_featured">
            <input type="checkbox" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $chef->is_featured))>
            <span>Feature on the homepage</span>
        </label>

        <x-admin.status-choice :value="$chef->is_published ? 'approved' : 'draft'" />

        <div class="flex flex-col gap-3 sm:flex-row">
            <x-ui.button type="submit" data-busy-label="Saving…"><span data-label>Save</span></x-ui.button>
            @unless ($isNew)
                <x-ui.button :href="route('chefs.show', [$chef->slug, 'preview' => 1])" variant="secondary" target="_blank" rel="noopener">Preview<span class="sr-only"> (opens in a new tab)</span></x-ui.button>
            @endunless
        </div>
    </form>

    @unless ($isNew)
        <x-admin.confirm-delete :action="route('admin.chefs.destroy', $chef)" label="Delete this chef" note="Their profile and photo are removed. Menus and photos linked to them are kept." />
    @endunless
@endsection
