{{--
    A group of radio buttons or tick boxes in a fieldset, with its error
    beside it. Each choice is a 44px+ tap target.
    <x-ui.choice-group name="meals_needed" type="checkbox" legend="Meals needed" :options="['breakfast' => 'Breakfast']" :value="['dinner']" required />
    Options may be value => label, or value => ['label' => ..., 'hint' => ...].
--}}
@props([
    'name',
    'legend',
    'type' => 'radio',
    'options' => [],
    'value' => null,
    'hint' => null,
    'required' => false,
    'columns' => 'sm:grid-cols-2',
    'large' => false,
])
@php
    $id = 'group-' . $name;
    $error = $errors->first($name) ?: $errors->first($name . '.*');
    $firstKey = array_key_first($errors->getMessages());
    $focusFirst = $error && ($firstKey === $name || str_starts_with((string) $firstKey, $name . '.'));
    $chosen = array_map('strval', (array) $value);
    $inputName = $type === 'checkbox' ? $name . '[]' : $name;
    $describedBy = collect([$hint ? "{$id}-hint" : null, $error ? "{$id}-error" : null])->filter()->implode(' ');
@endphp
<fieldset id="{{ $id }}" {{ $attributes->class('field') }} @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
    <legend @class(['field-label', 'mb-4 text-base' => $large])>
        {{ $legend }}
        @if ($required)
            <span class="text-ember" aria-hidden="true">*</span>
        @else
            <span class="font-normal text-muted">(optional)</span>
        @endif
    </legend>
    @if ($hint)
        <p id="{{ $id }}-hint" class="field-hint -mt-2 mb-4">{{ $hint }}</p>
    @endif
    <div class="grid gap-3 {{ $columns }}">
        @foreach ($options as $optValue => $opt)
            @php
                $optLabel = is_array($opt) ? $opt['label'] : $opt;
                $optHint = is_array($opt) ? ($opt['hint'] ?? null) : null;
                $optId = $id . '-' . \Illuminate\Support\Str::slug((string) $optValue);
            @endphp
            <label for="{{ $optId }}" @class([
                'choice group flex cursor-pointer gap-4 rounded-2xl border-2 bg-white transition-colors duration-250 has-[:checked]:border-aubergine has-[:checked]:bg-aubergine/5 has-[:focus-visible]:outline has-[:focus-visible]:outline-[3px] has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-aubergine',
                'border-ember' => $error,
                'border-line hover:border-aubergine/50' => ! $error,
                'min-h-tap items-center px-4 py-3' => ! $large,
                'items-start p-5' => $large,
            ])>
                <input
                    type="{{ $type }}"
                    id="{{ $optId }}"
                    name="{{ $inputName }}"
                    value="{{ $optValue }}"
                    class="{{ $large ? 'mt-1' : '' }} h-5 w-5 shrink-0 accent-aubergine focus-visible:outline-none"
                    @checked(in_array((string) $optValue, $chosen, true))
                    @if ($error) aria-invalid="true" @endif
                    @if ($focusFirst && $loop->first) autofocus @endif
                >
                <span>
                    <span @class(['block font-semibold', 'font-display text-xl font-normal' => $large])>{{ $optLabel }}</span>
                    @if ($optHint)
                        <span class="mt-1 block text-sm text-muted">{{ $optHint }}</span>
                    @endif
                </span>
            </label>
        @endforeach
    </div>
    @if ($error)
        <p id="{{ $id }}-error" class="field-error">{{ $error }}</p>
    @endif
</fieldset>
