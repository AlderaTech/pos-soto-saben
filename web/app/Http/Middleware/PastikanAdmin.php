<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->adalahAdmin()) {
            abort(403, 'Akun tidak memiliki akses admin.');
        }

        return $next($request);
    }
}
