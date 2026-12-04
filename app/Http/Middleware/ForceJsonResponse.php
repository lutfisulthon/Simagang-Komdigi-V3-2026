<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memaksa request diperlakukan sebagai permintaan JSON (Accept: application/json).
 * Dipakai untuk endpoint API mobile yang memakai controller web yang sama, supaya
 * selalu dibalas JSON (termasuk error validasi 422) dan bukan halaman HTML/redirect.
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
