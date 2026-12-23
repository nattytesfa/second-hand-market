<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectAdminsToDashboard
{
    /**
     * Admin and superadmin accounts are restricted to the admin area.
     * Any buyer/public page they reach should send them to their own dashboard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasAdminAccess()) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
