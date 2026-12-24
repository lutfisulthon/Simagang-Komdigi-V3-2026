<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsInstitusi
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check() || !auth()->user()->isInstitusi()) {
            abort(403, 'Unauthorized access.');
        }

        abort_if((bool) auth()->user()->institusi?->dinonaktifkan(), 403, 'Akun mitra Anda dinonaktifkan. Hubungi admin SIMAGANG.');

        return $next($request);
    }
}
