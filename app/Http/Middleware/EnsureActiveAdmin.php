<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login');
        }

        $admin = AdminUser::where('user_id', Auth::id())
            ->where('is_active', true)
            ->first();

        if (!$admin) {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'email' => 'Your account does not have active administrator access.',
            ]);
        }

        $request->attributes->set('adminUser', $admin);

        return $next($request);
    }
}
