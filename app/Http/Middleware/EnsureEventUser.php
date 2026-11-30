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

        if (! is_event_user(Auth::user())) {
            abort(403, 'Events account required.');
        }

        remember_path_auth_prefix('events');

        return $next($request);
    }
}
