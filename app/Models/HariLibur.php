<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Perbedaan hari libur sebuah kantor dari daftar resmi (config/hari_libur.php). */
class HariLibur extends Model
{
    use Concerns\BelongsToTenant, Concerns\TenantScoped;

    /** Libur tambahan yang ditandai kantor. */
    public const LIBUR = 'libur';

    /** Libur resmi, tetapi kantor ini tetap masuk. */
    public const MASUK = 'masuk';

    protected $fillable = ['tenant_id', 'tanggal', 'jenis', 'keterangan', 'created_by'];

    protected $casts = ['tanggal' => 'date'];
}
