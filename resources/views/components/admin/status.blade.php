{{-- Booking status badge (admin wording). <x-admin.status :status="$booking->status" /> --}}
@props(['status'])
@php
    $status = \App\Models\Booking::OLD_STATUSES[$status] ?? $status;
    $tone = [
        'new' => 'bg-saffron text-aubergine',
        'contacted' => 'bg-blush text-aubergine',
        'quoted' => 'bg-blush-soft text-aubergine ring-1 ring-inset ring-aubergine/30',
        'confirmed' => 'bg-aubergine text-light',
        'completed' => 'bg-light text-aubergine ring-1 ring-inset ring-aubergine/30',
        'cancelled' => 'bg-white text-ember ring-1 ring-inset ring-ember',
    ][$status] ?? 'bg-light text-aubergine';
@endphp
<span {{ $attributes->class("adm-badge {$tone}") }}>{{ \App\Models\Booking::statusLabel($status) }}</span>
