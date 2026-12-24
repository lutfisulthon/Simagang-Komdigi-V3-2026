<?php

namespace App\Http\Controllers\Industri;

use App\Http\Controllers\Admin\ActivityPostController;

/**
 * Aktivitas (artikel dan video) milik kantor sendiri. Alurnya sama dengan admin; TenantScope pada ActivityPost
 * membuat konten kantor lain tidak terlihat dan menghasilkan 404 bila dibuka lewat URL.
 */
class IndustriAktivitasController extends ActivityPostController
{
    protected string $rute = 'industri.aktivitas';
}
