<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every admin page: a signed-in, active admin only. Pages are never
 * cached or indexed.
 */
class EnsureActiveAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->guest(route('admin.login'));
        }

        $admin = AdminUser::where('user_id', Auth::id())
            ->where('is_active', true)
            ->first();

        if (! $admin) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('admin.login')->withErrors([
                'email' => 'Your account does not have active administrator access.',
            ]);
        }

        $request->attributes->set('adminUser', $admin);

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
