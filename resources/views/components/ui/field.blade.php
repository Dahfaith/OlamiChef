{{--
    Labelled form field with hint and server-side error.
    <x-ui.field name="guest_count" label="Number of guests" type="number" required min="1" />
    <x-ui.field name="experience" label="Experience" type="select" :options="$options" />
    <x-ui.field name="notes" label="Anything else?" type="textarea" hint="Optional" />
    Old input and $errors are picked up automatically.
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'hint' => null,
    'value' => null,
    'options' => [],
    'placeholder' => null,
    'required' => false,
    'error' => null,
    'optional' => true, // false: no "(optional)" marker, e.g. a field needed only after a "Yes"
])
@php
    $id = $id ?? 'field-' . str_replace(['[', ']', '.'], '-', $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $error = $error ?: $errors->first($errorKey);
    // The first field with an error gets focus when the page loads (no JavaScript needed).
    $autofocus = $error && array_key_first($errors->getMessages()) === $errorKey;
    $current = old($errorKey, $value);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $error ? "{$id}-error" : null])->filter()->implode(' ');
@endphp
<div {{ $attributes->only('class')->class('field') }}>
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @if ($required)
            <span class="text-ember" aria-hidden="true">*</span>
        @elseif ($optional)
            <span class="font-normal text-muted">(optional)</span>
        @endif
    </label>

    @php
        $common = $attributes->except('class')->merge([
            'id' => $id,
            'name' => $name,
            'aria-invalid' => $error ? 'true' : 'false',
            'aria-describedby' => $describedBy ?: null,
            'autofocus' => $autofocus ?: null,
        ]);
    @endphp

    @if ($type === 'textarea')
        <textarea {{ $common->class('field-control min-h-32') }} @required($required) @if ($placeholder) placeholder="{{ $placeholder }}" @endif>{{ $current }}</textarea>
    @elseif ($type === 'select')
        <select {{ $common->class('field-control appearance-none bg-[length:1.25rem] bg-[right_1rem_center] bg-no-repeat pr-12') }} @required($required)
            style="background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%232A1526' stroke-width='2'%3E%3Cpath d='m5 8 5 5 5-5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;)">
            <option value="">{{ $placeholder ?? 'Choose one' }}</option>
            @foreach ($options as $optValue => $optLabel)
                <option value="{{ $optValue }}" @selected((string) $current === (string) $optValue)>{{ $optLabel }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $type }}" value="{{ $current }}" {{ $common->class('field-control') }} @required($required) @if ($placeholder) placeholder="{{ $placeholder }}" @endif>
    @endif

    @if ($hint)
        <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="field-error">{{ $error }}</p>
    @endif
</div>
