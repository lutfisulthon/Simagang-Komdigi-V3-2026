<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;

/** Tanda tangan, penanda tangan, atau template sertifikat kantor belum lengkap. */
class SertifikatBelumSiapException extends Exception
{
    protected $message = 'Sertifikat belum bisa dicetak karena tanda tangan atau data sertifikat kantor belum lengkap. Hubungi pengelola magang di kantor Anda.';

    public function render(Request $request)
    {
        return $request->expectsJson() || $request->is('api/*')
            ? response()->json(['success' => false, 'message' => $this->getMessage()], 409)
            : back()->with('error', $this->getMessage());
    }

    public function report(): bool
    {
        return true; // keadaan biasa, tidak perlu masuk log error
    }
}
