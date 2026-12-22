@extends('admin.layout')

@section('title', 'Settings')

@section('content')
<div class="border-b border-slate-200 pb-5">
    <p class="text-xs uppercase tracking-widest text-[#F26422] font-semibold">Configuration</p>
    <h1 class="text-3xl font-bold">Settings</h1>
</div>

<form method="POST" action="{{ route('admin.settings.notifications') }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    @csrf
    <h2 class="text-xl font-bold">Booking Notification Settings</h2>
    <div>
        <label class="block text-xs uppercase text-slate-500 mb-1">Owner Notification Email</label>
        <input type="email" name="owner_notification_email" value="{{ $notifications['owner_notification_email'] ?? '' }}" placeholder="owner@olamichef.co.za" class="w-full max-w-md rounded-xl border border-slate-300 px-3 py-2 text-sm">
    </div>
    <label class="inline-flex items-center gap-2 text-xs font-semibold">
        <input type="checkbox" name="email_notifications_enabled" value="1" {{ ($notifications['email_notifications_enabled'] ?? true) ? 'checked' : '' }}>
        Enable Email Notifications
    </label>
    <div>
        <button type="submit" class="px-6 py-2.5 rounded-full bg-[#18181B] text-white text-xs font-semibold hover:bg-[#F26422]">Save Settings</button>
    </div>
</form>

<form method="POST" action="{{ route('admin.settings.booking') }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    @csrf
    <h2 class="text-xl font-bold">Booking Form: Budget Bands</h2>
    <p class="text-sm text-slate-600 max-w-2xl">One band per line, exactly as guests should see it, for example a rand range you actually quote. Leave empty to hide the budget question on the live site. Guests can always choose "Prefer not to say".</p>
    <div>
        <label for="budget_bands" class="block text-xs uppercase text-slate-500 mb-1">Budget bands</label>
        <textarea id="budget_bands" name="budget_bands" rows="5" class="w-full max-w-md rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('budget_bands', implode("\n", $budgetBands)) }}</textarea>
        @error('budget_bands')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <button type="submit" class="px-6 py-2.5 rounded-full bg-[#18181B] text-white text-xs font-semibold hover:bg-[#F26422]">Save Budget Bands</button>
    </div>
</form>

<div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-6">
    <h2 class="text-xl font-bold">Administrator Access</h2>
    <div class="divide-y divide-slate-100">
        @foreach($admins as $a)
            <div class="py-3 flex items-center justify-between text-sm">
                <div>
                    <p class="font-semibold">{{ $a->full_name }} <span class="text-xs text-[#F26422]">({{ $a->role }})</span></p>
                    <p class="text-xs text-slate-500">{{ $a->email }}</p>
                </div>
                <span class="text-xs px-2.5 py-1 rounded-full {{ $a->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500' }}">
                    {{ $a->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
        @endforeach
    </div>

    @if($currentAdmin->role === 'owner')
        <form method="POST" action="{{ route('admin.settings.admins.store') }}" class="bg-slate-50 rounded-xl p-5 space-y-4">
            @csrf
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">Add Administrator</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input type="text" name="full_name" required placeholder="Full Name" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <input type="email" name="email" required placeholder="Email Address" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <input type="password" name="password" required minlength="8" placeholder="Password (min 8 chars)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <select name="role" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="manager">Manager</option>
                    <option value="owner">Owner</option>
                </select>
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-full bg-[#F26422] text-white text-xs font-semibold">Create Admin</button>
        </form>
    @endif
</div>

<form method="POST" action="{{ route('admin.settings.password') }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
    @csrf
    <h2 class="text-xl font-bold">Change My Password</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <input type="password" name="current_password" required placeholder="Current Password" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="password" name="password" required minlength="8" placeholder="New Password (min 8 chars)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="password" name="password_confirmation" required minlength="8" placeholder="Confirm New Password" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
    </div>
    <button type="submit" class="px-6 py-2.5 rounded-full bg-[#18181B] text-white text-xs font-semibold hover:bg-[#F26422]">Update Password</button>
</form>
@endsection
