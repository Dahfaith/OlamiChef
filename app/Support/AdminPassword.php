<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Admin passwords: one set of rules for the settings page and the
 * admin:set-password command. Passwords are never logged or shown.
 */
class AdminPassword
{
    public const MIN = 12;

    /** Passwords that must never work: the old local default and obvious ones. */
    private const REFUSED = ['olamiadmin2026!', 'password1234', 'olamichef2026', 'changeme1234', 'admin1234567'];

    /** Why this password can't be used, or null if it can. */
    public static function problem(string $password, ?User $user = null): ?string
    {
        if (mb_strlen($password) < self::MIN) {
            return 'Use at least ' . self::MIN . ' characters.';
        }
        if (in_array(mb_strtolower($password), self::REFUSED, true)) {
            return 'That password is too easy to guess. Choose another.';
        }
        if ($user && mb_strtolower($password) === mb_strtolower($user->email)) {
            return 'The password can’t be your email address.';
        }

        return null;
    }

    /**
     * Save a new password and sign out every other session of this account:
     * stored sessions are removed (except $keepSessionId) and the
     * "remember me" token is replaced.
     */
    public static function set(User $user, string $password, ?string $keepSessionId = null): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($keepSessionId, fn ($q) => $q->where('id', '!=', $keepSessionId))
                ->delete();
        }
    }
}
