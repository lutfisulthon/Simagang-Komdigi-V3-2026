<?php

namespace App\Http\Middleware;

use App\Support\PublicChat;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chat Publik hanya untuk admin, mentor, peserta magang, dan akun industri yang aktif (lihat PublicChat::canAccess). */
class EnsurePublicChatAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        if (PublicChat::isBlocked($user)) {
            abort(403, 'Akun Anda tidak aktif sehingga tidak dapat memakai Chat Publik.');
        }

        if (! PublicChat::canAccess($user)) {
            abort(403, 'Chat Publik hanya untuk admin, mentor, peserta magang, dan industri yang sudah disetujui.');
        }

        return $next($request);
    }
}
