<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SuperAdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        // Not found, rather than forbidden: others need not learn it exists.
        abort_unless($request->user()?->is_super_admin, 404);

        return $next($request);
    }
}
