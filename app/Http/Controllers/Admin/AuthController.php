<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** Wrong passwords allowed per email and connection before a pause. */
    public const MAX_ATTEMPTS = 5;

    public const LOCK_SECONDS = 900;

    public function showLogin()
    {
        if (Auth::check() && AdminUser::where('user_id', Auth::id())->where('is_active', true)->exists()) {
            return redirect()->route('admin.dashboard');
        }

        return response()->view('admin.login')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $key = 'admin-login:' . sha1(Str::lower($credentials['email']) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            return back()->withErrors([
                'email' => "Too many attempts. Try again in {$minutes} " . ($minutes === 1 ? 'minute' : 'minutes') . '.',
            ])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, self::LOCK_SECONDS);

            return back()->withErrors(['email' => 'That email and password don’t match an admin account.'])->onlyInput('email');
        }

        $admin = AdminUser::where('user_id', Auth::id())->where('is_active', true)->first();
        if (! $admin) {
            Auth::logout();
            RateLimiter::hit($key, self::LOCK_SECONDS);

            return back()->withErrors(['email' => 'That email and password don’t match an admin account.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->attributes->set('adminUser', $admin);
        Audit::record('admin.login', $admin, 'Signed in.');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
