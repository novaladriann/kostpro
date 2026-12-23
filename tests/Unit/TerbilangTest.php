<?php

namespace Tests\Unit;

use App\Support\Terbilang;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    public function test_konversi_nominal_rupiah_ke_terbilang_indonesia(): void
    {
        $this->assertSame('Nol Rupiah', Terbilang::rupiah(0));
        $this->assertSame('Sebelas Rupiah', Terbilang::rupiah(11));
        $this->assertSame('Seratus Rupiah', Terbilang::rupiah(100));
        $this->assertSame('Seribu Lima Ratus Rupiah', Terbilang::rupiah(1500));
        $this->assertSame('Tiga Ratus Tujuh Puluh Lima Ribu Rupiah', Terbilang::rupiah(375000));
        $this->assertSame('Satu Juta Dua Ratus Lima Puluh Ribu Rupiah', Terbilang::rupiah(1250000));
        $this->assertSame('Lima Juta Rupiah', Terbilang::rupiah(5000000));
        $this->assertSame('Satu Miliar Rupiah', Terbilang::rupiah(1000000000));
    }

    public function test_ekstrak_kota_dari_alamat_kost(): void
    {
        $this->assertSame('Cirebon', Terbilang::ekstrakKota('Jl. Siliwangi No. 12, Cirebon'));
        $this->assertSame('Bandung', Terbilang::ekstrakKota('Jl. Merdeka No. 10, Kota Bandung 40111'));
        $this->assertNull(Terbilang::ekstrakKota('Jl. Merdeka No. 10'));
        $this->assertNull(Terbilang::ekstrakKota(null));
    }
}
