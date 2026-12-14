<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest('/admin/login');
        }

        if (! $user->isActive() || ! $user->canAccessAdmin()) {
            abort(403, 'Akun ini tidak memiliki akses panel admin.');
        }

        return $next($request);
    }
}
