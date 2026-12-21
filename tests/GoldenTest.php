<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use CoretaxXml\Coretax;
use CoretaxXml\TaxInvoice;
use CoretaxXml\ValidationException;
use DOMDocument;
use PHPUnit\Framework\TestCase;

final class GoldenTest extends TestCase
{
    private const TIN = '1091031210912281';
    private const IDTKU = '1091031210912281000000';

    private function sampleInvoice(): TaxInvoice
    {
        return TaxInvoice::make(
            date: '2025-02-02',
            trxCode: '07',
            addInfo: 'TD.00502',
            customDoc: '00004092893220241216000270',
            customDocMonthYear: '122024',
            facilityStamp: 'TD.01102',
        )
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, country: 'IND', email: 'someemail@gmail.com') // contoh DJP memakai IND (default kita IDN)
            ->item(name: 'Barang', unit: 'UM.0001', price: 15000, qty: 200, discount: 100000, vatRate: 11, stlgRate: 20);
    }

    private static function canonical(string $xml): string
    {
        $doc = new DOMDocument();
        $doc->preserveWhiteSpace = false;
        $doc->loadXML($xml);

        return $doc->C14N();
    }

    public function test_xml_sama_dengan_contoh_djp(): void
    {
        $xml = Coretax::taxInvoices(self::TIN)->add($this->sampleInvoice())->toXml();

        $expected = file_get_contents(__DIR__ . '/fixtures/sample-faktur-pk-v1.4.xml');

        $this->assertSame(self::canonical($expected), self::canonical($xml));
    }

    public function test_elemen_kosong_self_closing_dan_deklarasi_utf8(): void
    {
        $xml = Coretax::taxInvoices(self::TIN)->add($this->sampleInvoice())->toXml();

        $this->assertStringContainsString('<RefDesc/>', $xml);
        $this->assertStringStartsWith('<?xml version="1.0" encoding="utf-8"?>', $xml);
    }

    public function test_teks_berisi_ampersand_ter_escape(): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, name: 'A & B <C>')
            ->item(name: 'Kopi & Teh', unit: 'UM.0001', price: 1000, qty: 1);

        $xml = Coretax::taxInvoices(self::TIN)->add($inv)->toXml();

        $this->assertStringContainsString('<BuyerName>A &amp; B &lt;C&gt;</BuyerName>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
    }

    public function test_pembeli_paspor_ditulis_dengan_nol_dan_nomor_dokumen(): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyerWithoutTin(document: 'Passport', documentNumber: 'A1234567', country: 'SGP', name: 'John Tan', address: 'Orchard Road')
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $xml = Coretax::taxInvoices(self::TIN)->add($inv)->toXml();

        $this->assertStringContainsString('<BuyerTin>0000000000000000</BuyerTin>', $xml);
        $this->assertStringContainsString('<BuyerDocument>Passport</BuyerDocument>', $xml);
        $this->assertStringContainsString('<BuyerCountry>SGP</BuyerCountry>', $xml);
        $this->assertStringContainsString('<BuyerDocumentNumber>A1234567</BuyerDocumentNumber>', $xml);
        $this->assertStringContainsString('<BuyerIDTKU>000000</BuyerIDTKU>', $xml);
    }

    public function test_negara_pembeli_default_idn_bukan_ind(): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $xml = Coretax::taxInvoices(self::TIN)->add($inv)->toXml();

        $this->assertStringContainsString('<BuyerCountry>IDN</BuyerCountry>', $xml);
    }

    public function test_kode_04_menulis_dpp_nilai_lain_dan_tarif_12(): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang ABC', unit: 'UM.0002', price: 12000000, qty: 10);

        $xml = Coretax::taxInvoices(self::TIN)->add($inv)->toXml();

        $this->assertMatchesRegularExpression(
            '#<TaxBase>120000000</TaxBase>\s*<OtherTaxBase>110000000</OtherTaxBase>\s*<VATRate>12</VATRate>\s*<VAT>13200000</VAT>#',
            $xml,
        );
    }

    public function test_angka_manual_kode_lain_ditulis_apa_adanya(): void
    {
        $g = \CoretaxXml\GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1)
            ->withAmounts(taxBase: '1000', otherTaxBase: '1000', vat: '999', stlg: '0');
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '07')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->addItem($g);

        $xml = Coretax::taxInvoices(self::TIN)->add($inv)->toXml();

        $this->assertStringContainsString('<VAT>999</VAT>', $xml);
    }

    public function test_toxml_melempar_validationexception_bila_tidak_valid(): void
    {
        $this->expectException(ValidationException::class);

        Coretax::taxInvoices('bukan-tin')->add($this->sampleInvoice())->toXml();
    }

    public function test_validate_mengembalikan_daftar_error_tanpa_melempar(): void
    {
        $this->assertSame([], Coretax::taxInvoices(self::TIN)->add($this->sampleInvoice())->validate());
        $this->assertNotSame([], Coretax::taxInvoices('x')->validate());
    }
}
