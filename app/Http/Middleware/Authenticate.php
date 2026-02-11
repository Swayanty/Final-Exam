<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Authenticate
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('user_id')) {
            // Redirect to login if not authenticated
            return redirect('/login');
        }

        return $next($request);
    }
}
