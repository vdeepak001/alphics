<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanManageLeads
{
    /**
     * Prevent Teacher accounts from accessing Leads management.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canManageLeads(), 403);

        return $next($request);
    }
}
