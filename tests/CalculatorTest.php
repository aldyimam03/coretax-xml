<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use CoretaxXml\Calculator;
use CoretaxXml\Decimal;
use CoretaxXml\GoodService;
use CoretaxXml\TaxInvoice;
use PHPUnit\Framework\TestCase;

final class CalculatorTest extends TestCase
{
    public function test_kode_07_angka_sesuai_contoh_djp(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 15000, qty: 200, discount: 100000, vatRate: 11, stlgRate: 20);

        $a = Calculator::lineAmounts($g, '07');

        $this->assertSame('2900000', $a->taxBase->toXml());
        $this->assertSame('2900000', $a->otherTaxBase->toXml());
        $this->assertSame('319000', $a->vat->toXml());
        $this->assertSame('580000', $a->stlg->toXml());
    }

    public function test_kode_04_sesuai_template_excel_djp(): void
    {
        // Sample Faktur PK Template v1.6.1: harga 12.000.000 x 10, tarif PPnBM 10 dan 12
        $g = GoodService::make(name: 'Barang ABC', unit: 'UM.0002', price: 12000000, qty: 10, stlgRate: 10);
        $h = GoodService::make(name: 'Barang EFG', unit: 'UM.0002', price: 12000000, qty: 10, stlgRate: 12);

        $a = Calculator::lineAmounts($g, '04');

        $this->assertSame('120000000', $a->taxBase->toXml());
        $this->assertSame('110000000', $a->otherTaxBase->toXml());
        $this->assertSame('13200000', $a->vat->toXml());
        $this->assertSame('11000000', $a->stlg->toXml());
        $this->assertSame('13200000', Calculator::lineAmounts($h, '04')->stlg->toXml());
    }

    public function test_kode_04_pembulatan_komersial_dua_desimal(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1234567, qty: 1);

        $a = Calculator::lineAmounts($g, '04');

        $this->assertSame('1131686.42', $a->otherTaxBase->toXml()); // 11/12 x 1.234.567 = 1.131.686,4166...
        $this->assertSame('135802.37', $a->vat->toXml());          // 12% x 1.131.686,42
    }

    public function test_kode_04_diskon_dikurangi_sebelum_sebelas_per_dua_belas(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000000, qty: 3, discount: 100000);

        $a = Calculator::lineAmounts($g, '04');

        $this->assertSame('2900000', $a->taxBase->toXml());
        $this->assertSame('2658333.33', $a->otherTaxBase->toXml());
        $this->assertSame('319000', $a->vat->toXml());
    }

    public function test_kode_01_barang_mewah_tarif_12_dpp_penuh(): void
    {
        $g = GoodService::make(name: 'Mobil', unit: 'UM.0001', price: 12000000, qty: 1, vatRate: 12);

        $a = Calculator::lineAmounts($g, '01');

        $this->assertSame('12000000', $a->otherTaxBase->toXml());
        $this->assertSame('1440000', $a->vat->toXml()); // contoh DJP: DPP 12.000.000 -> PPN 1.440.000
    }

    public function test_tarif_default_12_untuk_kode_04_dan_11_untuk_lainnya_tapi_eksplisit_menang(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);
        $nol = GoodService::make(name: 'Ekspor', unit: 'UM.0001', price: 1000, qty: 2, vatRate: 0);

        $this->assertSame('12', Calculator::vatRate($g, '04')->toXml());
        $this->assertSame('11', Calculator::vatRate($g, '07')->toXml());
        $this->assertSame('11', Calculator::vatRate($g, '01')->toXml());
        $this->assertSame('0', Calculator::vatRate($nol, '04')->toXml());
        $this->assertSame('0', Calculator::lineAmounts($nol, '01')->vat->toXml());
    }

    public function test_qty_pecahan_tepat(): void
    {
        $g = GoodService::make(name: 'Kain', unit: 'UM.0003', price: 10001, qty: '0.5');

        $this->assertSame('5000.5', Calculator::lineAmounts($g, '07')->taxBase->toXml());
    }

    public function test_angka_manual_disimpan_terpisah_dari_hasil_hitung(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1)
            ->withAmounts(taxBase: '1000', otherTaxBase: '1000', vat: '110', stlg: '0');

        $this->assertNotNull($g->manual);
        $this->assertSame('110', $g->manual->vat->toXml());
    }

    public function test_item_faktur_meneruskan_named_parameter(): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $this->assertCount(1, $inv->items);
        $this->assertTrue($inv->items[0]->price->compare(Decimal::of(1000)) === 0);
        $this->assertNull($inv->items[0]->vatRate);
    }
}
