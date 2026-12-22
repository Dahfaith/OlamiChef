{{-- Draft / Approved badge. <x-admin.state :approved="$item->status === 'approved'" /> --}}
@props(['approved' => false])
@if ($approved)
    <span {{ $attributes->class('adm-badge bg-aubergine text-light') }}>Approved</span>
@else
    <span {{ $attributes->class('adm-badge bg-saffron text-aubergine') }}>Draft</span>
@endif
