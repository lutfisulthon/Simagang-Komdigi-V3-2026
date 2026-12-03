<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Intern;
use Illuminate\Http\Request;

/**
 * Mengambil data peserta magang milik akun yang login (API mobile).
 * Akun intern yang belum punya data peserta dibalas 404 JSON, bukan error 500.
 */
trait ResolvesIntern
{
    protected function currentIntern(Request $request): Intern
    {
        $intern = $request->user()->intern;

        if (!$intern) {
            abort(response()->json([
                'success' => false,
                'message' => 'Data peserta magang tidak ditemukan.',
            ], 404));
        }

        return $intern;
    }
}
