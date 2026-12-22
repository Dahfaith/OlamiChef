<?php

use App\Models\AdminUser;
use App\Models\User;
use App\Support\AdminPassword;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Retired. Railway's pre-deploy step still calls it, so it must succeed, but
 * a deploy must never change a password. It does nothing now.
 */
Artisan::command('admin:reset-owner-password', function () {
    $this->line('admin:reset-owner-password is retired and changed nothing. Use: php artisan admin:set-password');

    return 0;
})->purpose('Retired: does nothing (deploys never change passwords)');

/*
 * Set an admin's password. The password is typed as hidden input (never an
 * argument, so it stays out of shell history) and is never printed or logged.
 * Every other session of that account is signed out.
 */
Artisan::command('admin:set-password {email? : The admin account email}', function () {
    $email = trim((string) ($this->argument('email') ?: $this->ask('Admin email')));
    $user = User::where('email', $email)->first();

    if (! $user || ! AdminUser::where('user_id', $user->id)->exists()) {
        $this->error('No admin account has that email. Run php artisan admin:list to see them.');

        return 1;
    }

    $password = (string) $this->secret('New password (hidden, at least 12 characters)');
    $confirm = (string) $this->secret('Type it again');

    if ($problem = AdminPassword::problem($password, $user)) {
        $this->error($problem);

        return 1;
    }
    if (! hash_equals($password, $confirm)) {
        $this->error('The two passwords did not match. Nothing was changed.');

        return 1;
    }

    AdminPassword::set($user, $password);
    $this->info('Password changed. Every other session for this account has been signed out.');

    return 0;
})->purpose('Set an admin password (hidden input); signs out other sessions');

Artisan::command('admin:list', function () {
    $rows = AdminUser::with('user')->orderBy('id')->get()->map(fn (AdminUser $a) => [
        $a->id, $a->user?->email ?? $a->email, $a->full_name, $a->role, $a->is_active ? 'yes' : 'no',
        $a->created_at?->toDateString(),
    ]);
    $this->table(['ID', 'Email', 'Name', 'Role', 'Active', 'Created'], $rows->all());

    return 0;
})->purpose('List admin accounts (no passwords)');
