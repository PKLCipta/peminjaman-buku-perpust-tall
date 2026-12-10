<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class BookTest extends TestCase
{
    public function test_menghitung_total_denda(): void
    {
        $dendaPerHari = 1000;
        $jumlahHari = 5;

        $totalDenda = $dendaPerHari * $jumlahHari;

        $this->assertEquals(5000, $totalDenda);
    }

    public function test_stok_buku_tidak_boleh_negatif(): void
    {
        $stok = 5;

        $this->assertGreaterThanOrEqual(0, $stok);
    }
}
