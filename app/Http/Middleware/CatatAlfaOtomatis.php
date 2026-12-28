<?php

namespace App\Http\Middleware;

use App\Services\AlfaService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Catat alfa saat aplikasi dibuka, agar tidak bergantung pada cron. Kegagalannya tidak boleh mengganggu halaman. */
class CatatAlfaOtomatis
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('attendance.alfa_saat_dibuka')) {
            try {
                app(AlfaService::class)->catatBilaPerlu();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $next($request);
    }
}
