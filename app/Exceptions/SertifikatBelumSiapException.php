<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;

/** Kantor belum mengunggah template atau tanda tangan sertifikatnya. */
class SertifikatBelumSiapException extends Exception
{
    protected $message = 'Sertifikat belum bisa dicetak karena template atau tanda tangan kantor belum diunggah. Hubungi pengelola magang di kantor Anda.';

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
