@extends('admin.layout')

@section('title', 'Gallery')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="adm-h1">Gallery</h1>
            <p class="mt-2 text-muted">Photos from real Olami events only. New photos start as drafts.</p>
        </div>
        <x-ui.button :href="route('gallery', ['preview' => 1])" variant="secondary" size="sm" target="_blank" rel="noopener">Preview with drafts<span class="sr-only"> (opens in a new tab)</span></x-ui.button>
    </div>

    <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="adm-card space-y-6" data-once aria-labelledby="upload-title">
        @csrf
        <h2 id="upload-title" class="adm-h2">Upload a photo</h2>
        @unless ($canProcess)
            <p class="rounded-2xl border-l-4 border-ember bg-light p-4 font-semibold" role="alert">Photo processing isn’t available on this server, so uploads are turned off.</p>
        @endunless
        <x-ui.field name="image" label="Photo" type="file" required accept="image/jpeg,image/png,image/webp"
            hint="JPG, PNG or WebP, up to 12 MB. It is resized, compressed and saved without location or camera data." />
        <div class="grid gap-6 sm:grid-cols-2">
            <x-ui.field name="title" label="Title" required />
            <x-ui.field name="category" label="Category" type="select" required :options="$categories" />
            <x-ui.field name="alt_text" label="What the photo shows (for screen readers)" required class="sm:col-span-2" hint="e.g. Chef plating a lamb course at a dinner in Franschhoek." />
            <x-ui.field name="caption" label="Caption" class="sm:col-span-2" />
            <x-ui.field name="chef_id" label="Chef in the photo" type="select" :options="$chefs->all()" placeholder="No chef named" />
        </div>
        @php $consentError = $errors->first('consent'); @endphp
        <div class="field">
            <label class="adm-check {{ $consentError ? 'border-ember' : '' }}" for="consent">
                <input type="checkbox" id="consent" name="consent" value="1" required @checked(old('consent'))
                    @if ($consentError) aria-invalid="true" aria-describedby="consent-error" @endif>
                <span><span class="font-semibold">This photo is from a real Olami event, and everyone who can be recognised in it agreed to it being used on the website.</span>
                    <span class="block text-sm text-muted">Not stock photos. Your confirmation is recorded with the photo.</span></span>
            </label>
            @if ($consentError)<p id="consent-error" class="field-error">{{ $consentError }}</p>@endif
        </div>
        <x-ui.button type="submit" data-busy-label="Uploading…" :disabled="! $canProcess"><span data-label>Upload as draft</span></x-ui.button>
    </form>

    <section aria-labelledby="photos-title">
        <h2 id="photos-title" class="adm-h2">Photos ({{ $items->count() }})</h2>
        @if ($items->isEmpty())
            <div class="adm-card mt-4"><p>No photos yet.</p></div>
        @else
            <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <li class="overflow-hidden rounded-3xl border border-line bg-white">
                        <img src="{{ $item->image_url }}" alt="{{ $item->alt_text }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                        <div class="space-y-3 p-4">
                            <p class="flex flex-wrap items-center gap-2"><x-admin.state :approved="$item->is_published" /><span class="font-semibold">{{ $item->title }}</span></p>
                            <p class="text-sm text-muted">{{ $categories[$item->category] ?? $item->category }}
                                · {{ $item->consent_confirmed_at ? 'Consent confirmed ' . \App\Support\Format::date($item->consent_confirmed_at) : 'Consent not recorded' }}</p>
                            <details>
                                <summary class="btn-secondary btn-sm cursor-pointer list-none [&::-webkit-details-marker]:hidden">Edit…</summary>
                                <form method="POST" action="{{ route('admin.gallery.update', $item) }}" class="mt-3 space-y-4" data-once>
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.field name="title" :id="'t-' . $item->id" label="Title" required :value="$item->title" />
                                    <x-ui.field name="alt_text" :id="'a-' . $item->id" label="What it shows" required :value="$item->alt_text" />
                                    <x-ui.field name="caption" :id="'c-' . $item->id" label="Caption" :value="$item->caption" />
                                    <x-ui.field name="category" :id="'g-' . $item->id" label="Category" type="select" required :options="$categories" :value="$item->category" />
                                    <x-ui.field name="chef_id" :id="'h-' . $item->id" label="Chef" type="select" :options="$chefs->all()" :value="$item->chef_id" placeholder="No chef named" />
                                    <x-ui.field name="display_order" :id="'o-' . $item->id" label="Order" type="number" min="0" :value="$item->display_order" />
                                    <label class="adm-check" for="f-{{ $item->id }}"><input type="checkbox" id="f-{{ $item->id }}" name="is_featured" value="1" @checked($item->is_featured)><span>Feature first</span></label>
                                    @unless ($item->consent_confirmed_at)
                                        <label class="adm-check" for="k-{{ $item->id }}"><input type="checkbox" id="k-{{ $item->id }}" name="consent" value="1">
                                            <span>Real Olami event; everyone shown agreed. (Needed to approve.)</span></label>
                                    @endunless
                                    <fieldset>
                                        <legend class="field-label">Status</legend>
                                        <div class="grid grid-cols-2 gap-2">
                                            @foreach (['draft' => 'Draft', 'approved' => 'Approved'] as $v => $l)
                                                <label class="adm-check" for="s-{{ $item->id }}-{{ $v }}"><input type="radio" id="s-{{ $item->id }}-{{ $v }}" name="status" value="{{ $v }}" @checked(($item->is_published ? 'approved' : 'draft') === $v)><span>{{ $l }}</span></label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                    <x-ui.button type="submit" size="sm">Save</x-ui.button>
                                </form>
                            </details>
                            <x-admin.confirm-delete :action="route('admin.gallery.destroy', $item)" label="Delete photo" />
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
