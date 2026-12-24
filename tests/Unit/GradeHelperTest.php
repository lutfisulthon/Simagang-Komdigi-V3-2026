<?php

namespace Tests\Unit;

use Tests\TestCase;

/** Huruf nilai harus sama dengan "Bobot Nilai" yang tercetak di sertifikat. */
class GradeHelperTest extends TestCase
{
    public function test_skala_sama_dengan_cetakan_sertifikat(): void
    {
        foreach ([100 => 'A', 85 => 'A', 84 => 'B+', 80 => 'B+', 79 => 'B', 70 => 'B', 69 => 'C+', 65 => 'C+',
            64 => 'C', 57 => 'C', 55 => 'C', 54 => 'D', 40 => 'D', 39 => 'E', 0 => 'E'] as $nilai => $huruf) {
            $this->assertSame($huruf, scoreToGrade($nilai), "Nilai {$nilai}");
        }
    }
}
