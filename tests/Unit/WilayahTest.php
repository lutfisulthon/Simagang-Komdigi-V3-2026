<?php

namespace Tests\Unit;

use App\Support\Wilayah;
use PHPUnit\Framework\TestCase;

class WilayahTest extends TestCase
{
    public function test_nama_kota_untuk_surat_tanpa_sebutan_wilayah(): void
    {
        $this->assertSame('Jakarta Selatan', Wilayah::namaKota('Kota Administrasi Jakarta Selatan'));
        $this->assertSame('Jakarta Utara', Wilayah::namaKota('Kota Administrasi Jakarta Utara '));
        $this->assertSame('Kepulauan Seribu', Wilayah::namaKota('Kabupaten Administrasi Kepulauan Seribu'));
        $this->assertSame('Makassar', Wilayah::namaKota('Kota Makassar'));
        $this->assertSame('Gowa', Wilayah::namaKota('Kab. Gowa'));
        $this->assertSame('', Wilayah::namaKota(null));
    }
}
