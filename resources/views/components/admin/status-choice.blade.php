{{-- Draft / Approved radio pair. <x-admin.status-choice :value="$approved ? 'approved' : 'draft'" /> --}}
@props(['value' => 'draft', 'name' => 'status', 'hint' => 'Only approved items appear on the website. Use Preview to check a draft first.'])
@php $value = old($name, $value); @endphp
<x-ui.choice-group :name="$name" legend="Status" :options="['draft' => 'Draft', 'approved' => 'Approved']" :value="$value" required columns="grid-cols-2 max-w-sm" :hint="$hint" />
