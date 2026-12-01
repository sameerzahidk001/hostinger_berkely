<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureEventUser
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('admin')->check()) {
            return $next($request);
        }

        if (! Auth::check()) {
            return redirect()->guest(path_login_url('events'));
        }

        // School (or other) accounts use the same email — grant Events portal access
        // without creating a second user or wiping LMS roles.
        if (! is_event_user(Auth::user())) {
            ensure_event_portal_access(Auth::user());
        }

        if (! is_event_user(Auth::user())) {
            abort(403, 'Events account required.');
        }

        remember_path_auth_prefix('events');

        return $next($request);
    }
}
