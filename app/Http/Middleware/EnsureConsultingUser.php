<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureConsultingUser
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('admin')->check()) {
            return $next($request);
        }

        if (! Auth::check()) {
            return redirect()->guest(path_login_url('consulting'));
        }

        if (! is_consulting_user(Auth::user())) {
            ensure_consulting_portal_access(Auth::user());
        }

        if (! is_consulting_user(Auth::user())) {
            abort(403, 'Consulting account required.');
        }

        remember_path_auth_prefix('consulting');

        return $next($request);
    }
}
