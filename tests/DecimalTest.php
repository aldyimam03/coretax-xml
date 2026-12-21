<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use CoretaxXml\Decimal;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DecimalTest extends TestCase
{
    public function test_perkalian_desimal_tanpa_selisih_float(): void
    {
        $this->assertSame('0.3', Decimal::of('0.10')->mul(Decimal::of(3))->toXml());
    }

    public function test_dpp_contoh_djp(): void
    {
        $dpp = Decimal::of(15000)->mul(Decimal::of(200))->sub(Decimal::of(100000));

        $this->assertSame('2900000', $dpp->toXml());
    }

    public function test_persen_dari_dpp_contoh_djp(): void
    {
        $vat = Decimal::of(11)->percentOf(Decimal::of(2900000));

        $this->assertSame('319000', $vat->toXml());
    }

    public function test_pembulatan_half_away_from_zero(): void
    {
        $this->assertSame('2.35', Decimal::of('2.345')->round(2)->toXml());
        $this->assertSame('-2.35', Decimal::of('-2.345')->round(2)->toXml());
        $this->assertSame('2.34', Decimal::of('2.3449')->round(2)->toXml());
    }

    public function test_toxml_bulat_tanpa_desimal_dan_pecahan_maksimal_dua_desimal(): void
    {
        $this->assertSame('5000.5', Decimal::of('5000.50')->toXml());
        $this->assertSame('1.01', Decimal::of('1.005')->toXml());
        $this->assertSame('0', Decimal::of('-0.001')->toXml());
    }

    public function test_input_bukan_angka_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Decimal::of('abc');
    }

    public function test_lebih_dari_sepuluh_desimal_ditolak_bukan_dipotong_diam_diam(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Decimal::of('1.00000000009');
    }

    public function test_newline_di_akhir_angka_ditolak_sebagai_invalidargument(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Decimal::of("5\n");
    }

    public function test_skala_xml_adalah_satu_sumber_dengan_calculator(): void
    {
        $this->assertSame(Decimal::XML_SCALE, \CoretaxXml\Calculator::ROUND_SCALE);
        $this->assertSame(2, Decimal::XML_SCALE);
    }

    public function test_bilangan_bulat_besar_bukan_dianggap_banyak_desimal(): void
    {
        // regresi: 11 digit ke atas (mulai Rp 10 miliar) pernah ditolak sebagai "terlalu banyak desimal"
        $this->assertSame('12345678901', Decimal::of('12345678901')->toXml());
        $this->assertSame('12345678901', Decimal::of(12345678901)->toXml());
        $this->assertSame('99999999999.99', Decimal::of('99999999999.99')->toXml());
    }

    public function test_batas_dua_puluh_digit_bagian_bulat(): void
    {
        $this->assertSame(str_repeat('9', 20), Decimal::of(str_repeat('9', 20))->toXml());

        $this->expectException(InvalidArgumentException::class);
        Decimal::of(str_repeat('9', 21));
    }

    public function test_pesan_error_decimal_disanitasi_dan_dipotong(): void
    {
        foreach (["1\r\nFAKE LOG", "x\x01y", str_repeat('A', 5000)] as $buruk) {
            try {
                Decimal::of($buruk);
                $this->fail('harus melempar');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(0, preg_match('/[^\x20-\x7E]/', $e->getMessage()));
                $this->assertLessThan(120, strlen($e->getMessage()));
            }
        }
    }

    public function test_round_dengan_skala_negatif_ditolak_dengan_pesan_jelas(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Decimal::of(5)->round(-1);
    }

    public function test_skala_pembulatan_di_atas_presisi_ditolak_bukan_menghabiskan_memori(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Decimal::of(5)->round(2_000_000_000);
    }

    public function test_input_terlalu_panjang_ditolak_sebelum_diproses(): void
    {
        $this->assertSame('1', Decimal::of('0001')->toXml()); // nol di depan wajar tetap diterima

        $this->expectException(InvalidArgumentException::class);
        Decimal::of(str_repeat('0', 70) . '1');
    }

    public function test_pembagian_nol_melempar_divisionbyzeroerror_standar_php(): void
    {
        $this->expectException(\DivisionByZeroError::class);

        Decimal::of(5)->div(Decimal::of(0));
    }

    public function test_jumlah_digit_bagian_bulat(): void
    {
        $this->assertSame(0, Decimal::of(0)->integerDigits());
        $this->assertSame(3, Decimal::of('123.45')->integerDigits());
        $this->assertSame(21, Decimal::of(str_repeat('9', 20))->mul(Decimal::of(10))->integerDigits());
    }

    public function test_scale_dan_tostring_eksak(): void
    {
        $this->assertSame(0, Decimal::of('12.00')->scale());
        $this->assertSame(3, Decimal::of('12.001')->scale());
        $this->assertSame('12.001', (string) Decimal::of('12.001'));
    }

    public function test_compare_dan_isnegative(): void
    {
        $this->assertSame(-1, Decimal::of('1.5')->compare(Decimal::of('2')));
        $this->assertSame(0, Decimal::of('2.0')->compare(Decimal::of(2)));
        $this->assertTrue(Decimal::of('-0.01')->isNegative());
        $this->assertFalse(Decimal::of(0)->isNegative());
    }
}
