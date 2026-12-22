<?php

use Illuminate\Foundation\Inspiring;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:reset-owner-password', function () {
    $email = env('ADMIN_EMAIL', 'owner@olamichef.co.za');
    $password = (string) env('ADMIN_PASSWORD', '');

    if (strlen($password) < 12) {
        $this->error('ADMIN_PASSWORD must be set and at least 12 characters long.');

        return 1;
    }

    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("No user found with email {$email}.");

        return 1;
    }

    $user->forceFill(['password' => Hash::make($password)])->save();
    $this->info("Password reset for {$email}.");

    return 0;
})->purpose('Set the owner account password from ADMIN_EMAIL / ADMIN_PASSWORD');
