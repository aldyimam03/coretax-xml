<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use CoretaxXml\Safe;
use PHPUnit\Framework\TestCase;

final class SafeTest extends TestCase
{
    public function test_hanya_ascii_tercetak_dan_dipotong_ke_batas(): void
    {
        $this->assertSame('abc', Safe::text('abc'));
        $this->assertSame('a??b?c', Safe::text("a\r\nb\x01c"));
        $this->assertSame(str_repeat('A', 40) . '...', Safe::text(str_repeat('A', 5000)));
        $this->assertSame(str_repeat('?', 40) . '...', Safe::text(str_repeat("\x01", 5000)));
        $this->assertSame('', Safe::text(''));
    }

    public function test_string_sangat_besar_diproses_cepat_karena_dipotong_dulu(): void
    {
        $mulai = microtime(true);
        $hasil = Safe::text(str_repeat("\x01", 20_000_000));

        $this->assertSame(43, strlen($hasil));
        $this->assertLessThan(0.1, microtime(true) - $mulai);
    }
}
