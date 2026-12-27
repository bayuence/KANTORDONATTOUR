<?php

namespace Tests\Feature;

use App\Support\DateId;
use Tests\TestCase;

class DateIdTest extends TestCase
{
    public function test_formats_are_indonesian(): void
    {
        $this->assertSame('28 Desember 2026', DateId::tanggal('2026-12-28'));
        $this->assertSame('Desember 2026', DateId::bulan('2026-12'));
        $this->assertSame('1 Desember 2026 s/d 31 Desember 2026', DateId::rentang('2026-12-01 s/d 2026-12-31'));
        $this->assertSame('-', DateId::tanggal(null));
    }

    public function test_time_is_converted_to_wib_with_seconds(): void
    {
        // 19:13:45 UTC = 02:13:45 WIB (hari berikutnya)
        $this->assertSame('02:13:45', DateId::jam('2026-12-27T19:13:45Z'));
        $this->assertSame('28 Desember 2026, 02:13:45', DateId::tanggalJam('2026-12-27T19:13:45Z'));
    }
}
