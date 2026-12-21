<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use CoretaxXml\Calculator;
use CoretaxXml\Decimal;
use CoretaxXml\GoodService;
use CoretaxXml\TaxInvoice;
use CoretaxXml\UnsupportedTaxMode;
use PHPUnit\Framework\TestCase;

final class CalculatorTest extends TestCase
{
    public function test_angka_sesuai_contoh_djp(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 15000, qty: 200, discount: 100000, vatRate: 11, stlgRate: 20);

        $a = Calculator::lineAmounts($g);

        $this->assertSame('2900000', $a->taxBase->toXml());
        $this->assertSame('2900000', $a->otherTaxBase->toXml());
        $this->assertSame('319000', $a->vat->toXml());
        $this->assertSame('580000', $a->stlg->toXml());
    }

    public function test_qty_pecahan_tepat(): void
    {
        $g = GoodService::make(name: 'Kain', unit: 'UM.0003', price: 10001, qty: '0.5');

        $this->assertSame('5000.5', Calculator::lineAmounts($g)->taxBase->toXml());
    }

    public function test_tarif_12_ditolak_sampai_dpp_nilai_lain_didukung(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1, vatRate: 12);

        $this->expectException(UnsupportedTaxMode::class);

        Calculator::lineAmounts($g);
    }

    public function test_tarif_nol_dihitung_dengan_dpp_sama(): void
    {
        $g = GoodService::make(name: 'Ekspor', unit: 'UM.0001', price: 1000, qty: 2, vatRate: 0);

        $a = Calculator::lineAmounts($g);

        $this->assertSame('2000', $a->otherTaxBase->toXml());
        $this->assertSame('0', $a->vat->toXml());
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
    }
}
