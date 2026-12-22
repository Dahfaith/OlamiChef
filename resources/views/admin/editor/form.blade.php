@extends('admin.layout')

@section('title', $item ? 'Edit ' . $t['label'] : 'Add a ' . $t['label'])

@section('content')
    <div>
        <a href="{{ route('admin.' . $t['route'] . '.index') }}" class="link inline-flex min-h-tap items-center">← {{ $t['plural'] }}</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="adm-h1">{{ $item ? $item->{$t['title']} : 'Add a ' . $t['label'] }}</h1>
            @if ($item)<x-admin.state :approved="$item->status === 'approved'" />@endif
        </div>
    </div>

    <form method="POST" action="{{ $item ? route('admin.' . $t['route'] . '.update', $item->id) : route('admin.' . $t['route'] . '.store') }}"
          enctype="multipart/form-data" class="adm-card max-w-3xl space-y-6" data-once>
        @csrf
        @if ($item) @method('PATCH') @endif

        @foreach ($fields as $f)
            @if (($f['type'] ?? 'text') === 'file')
                @if ($item && $type === 'dishes' && $item->image_path)
                    <img src="{{ $item->image_path }}" alt="" class="h-40 w-32 rounded-t-full object-cover">
                @endif
                <x-ui.field :name="$f['name']" :label="$f['label']" type="file" accept="image/jpeg,image/png,image/webp" :hint="$f['hint'] ?? null" />
            @else
                <x-ui.field :name="$f['name']" :label="$f['label']" :type="$f['type'] ?? 'text'" :required="$f['required'] ?? false"
                    :options="$f['options'] ?? []" :placeholder="$f['placeholder'] ?? null" :hint="$f['hint'] ?? null"
                    :value="$values[$f['name']] ?? null" :rows="$f['rows'] ?? null" :min="$f['min'] ?? null" />
            @endif
        @endforeach

        <x-admin.status-choice :value="$values['status'] ?? 'draft'" />

        <div class="flex flex-col gap-3 sm:flex-row">
            <x-ui.button type="submit" data-busy-label="Saving…"><span data-label>Save</span></x-ui.button>
            @if ($item)
                <x-ui.button :href="$t['preview']" variant="secondary" target="_blank" rel="noopener">Preview<span class="sr-only"> (opens in a new tab)</span></x-ui.button>
            @endif
        </div>
    </form>

    @if ($item)
        <x-admin.confirm-delete :action="route('admin.' . $t['route'] . '.destroy', $item->id)" :label="'Delete this ' . $t['label']" />
    @endif
@endsection
