@extends('admin.layout')

@section('title', 'Settings')

@section('content')
    <h1 class="adm-h1">Settings</h1>

    <section class="adm-card space-y-4" aria-labelledby="email-title">
        <h2 id="email-title" class="adm-h2">Email</h2>
        @if ($emailOn)
            <p><span class="adm-badge bg-aubergine text-light">On</span> An email provider is connected.</p>
        @else
            <p><span class="adm-badge bg-saffron text-aubergine">Off</span> No email provider is connected, so the site sends no emails to guests or to you. New bookings appear here.</p>
        @endif
        <form method="POST" action="{{ route('admin.settings.notifications') }}" class="space-y-4" data-once>
            @csrf
            <x-ui.field name="owner_notification_email" label="Send new-booking alerts to" type="email" :value="$notifications['owner_notification_email'] ?? ''" hint="Used once email is on." />
            <label class="adm-check" for="email_notifications_enabled">
                <input type="checkbox" id="email_notifications_enabled" name="email_notifications_enabled" value="1" @checked($notifications['email_notifications_enabled'] ?? true)>
                <span>Email me about each new booking</span>
            </label>
            <x-ui.button type="submit" size="sm">Save</x-ui.button>
        </form>
    </section>

    <form method="POST" action="{{ route('admin.settings.booking') }}" class="adm-card space-y-5" data-once aria-labelledby="budget-title">
        @csrf
        <div class="flex flex-wrap items-center gap-3">
            <h2 id="budget-title" class="adm-h2">Budget bands</h2>
            @if ($budgetBands)<x-admin.state :approved="$budgetApproved" />@endif
        </div>
        <p class="text-muted">The budget question on the booking form. Write your own bands, one per line, in rand (e.g. “R5 000 – R10 000”). Guests see the question only once the bands are approved; while the list is empty it is hidden.</p>
        <x-ui.field name="budget_bands" label="Bands, one per line" type="textarea" rows="6" :value="implode(chr(10), $budgetBands)" />
        <x-admin.status-choice :value="$budgetApproved ? 'approved' : 'draft'" hint="Approved bands show to guests. Preview shows the booking form with draft bands." />
        <div class="flex flex-col gap-3 sm:flex-row">
            <x-ui.button type="submit" data-busy-label="Saving…"><span data-label>Save</span></x-ui.button>
            <x-ui.button :href="route('book', ['preview' => 1])" variant="secondary" target="_blank" rel="noopener">Preview the booking form<span class="sr-only"> (opens in a new tab)</span></x-ui.button>
        </div>
    </form>

    <section class="adm-card space-y-5" aria-labelledby="admins-title">
        <h2 id="admins-title" class="adm-h2">Admin accounts</h2>
        <ul class="divide-y divide-line">
            @foreach ($admins as $a)
                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <span><span class="font-semibold">{{ $a->full_name }}</span> <span class="block break-all text-sm text-muted">{{ $a->user?->email ?? $a->email }}</span></span>
                    <span class="flex gap-2">
                        <span class="adm-badge bg-light ring-1 ring-inset ring-aubergine/30">{{ ucfirst($a->role) }}</span>
                        @unless ($a->is_active)<span class="adm-badge bg-white text-ember ring-1 ring-inset ring-ember">Inactive</span>@endunless
                        @if ($a->id === $currentAdmin?->id)<span class="adm-badge bg-saffron text-aubergine">You</span>@endif
                    </span>
                    @if ($currentAdmin?->role === 'owner' && $a->id !== $currentAdmin->id)
                        <form method="POST" action="{{ route('admin.settings.admins.toggle', $a) }}" class="w-full sm:w-auto">
                            @csrf @method('PATCH')
                            <button type="submit" class="{{ $a->is_active ? 'btn-danger' : 'btn-secondary' }} btn-sm">{{ $a->is_active ? 'Switch off' : 'Switch on' }}<span class="sr-only"> {{ $a->email }}</span></button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($currentAdmin?->role === 'owner')
            <details>
                <summary class="btn-secondary btn-sm cursor-pointer list-none [&::-webkit-details-marker]:hidden">Add an admin…</summary>
                <form method="POST" action="{{ route('admin.settings.admins.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2" data-once>
                    @csrf
                    <x-ui.field name="full_name" label="Name" required />
                    <x-ui.field name="email" id="new-admin-email" label="Email" type="email" required autocomplete="off" />
                    <x-ui.field name="password" id="new-admin-password" label="Password" type="password" required autocomplete="new-password" hint="At least 12 characters. Share it with them in person or by phone, never by email." />
                    <x-ui.field name="password_confirmation" id="new-admin-password2" label="Password again" type="password" required autocomplete="new-password" />
                    <x-ui.field name="role" label="Role" type="select" required :options="['manager' => 'Manager', 'owner' => 'Owner']" value="manager" />
                    <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">Create account</x-ui.button></div>
                </form>
            </details>
        @endif
    </section>

    <form method="POST" action="{{ route('admin.settings.password') }}" class="adm-card max-w-2xl space-y-5" data-once aria-labelledby="password-title">
        @csrf
        <h2 id="password-title" class="adm-h2">Change your password</h2>
        <p class="text-muted">At least 12 characters. Changing it signs you out on every other device.</p>
        <x-ui.field name="current_password" label="Current password" type="password" required autocomplete="current-password" />
        <x-ui.field name="password" id="my-password" label="New password" type="password" required autocomplete="new-password" />
        <x-ui.field name="password_confirmation" id="my-password2" label="New password again" type="password" required autocomplete="new-password" />
        <x-ui.button type="submit" data-busy-label="Saving…"><span data-label>Change password</span></x-ui.button>
    </form>

    <section class="adm-card" aria-labelledby="audit-title">
        <h2 id="audit-title" class="adm-h2">Recent changes and downloads</h2>
        <p class="mt-1 text-muted">Every change, sign-in and download made in admin, newest first.</p>
        @if ($audit->isEmpty())
            <p class="mt-4 text-muted">Nothing recorded yet.</p>
        @else
            <ol class="mt-4 divide-y divide-line">
                @foreach ($audit as $log)
                    <li class="py-3">
                        <p class="text-sm text-muted"><time datetime="{{ $log->created_at->toIso8601String() }}">{{ \App\Support\Format::dateTime($log->created_at) }}</time> · {{ $log->admin_email ?? 'unknown' }}</p>
                        <p>{{ $log->summary ?? $log->action }}</p>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
@endsection
