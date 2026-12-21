<?php

declare(strict_types=1);

namespace CoretaxXml;

use XMLWriter as NativeXmlWriter;

/**
 * Menulis XML impor Faktur Pajak Keluaran dengan urutan elemen persis seperti contoh DJP v1.4.
 *
 * @internal Tidak memvalidasi apa pun. Pakai `Coretax::taxInvoices()->...->toXml()`, yang selalu memvalidasi dulu.
 */
final class XmlWriter
{
    /** @param list<TaxInvoice> $invoices */
    public static function write(string $tin, array $invoices): string
    {
        $w = new NativeXmlWriter();
        $w->openMemory();
        $w->setIndent(true);
        $w->setIndentString("\t");
        $w->startDocument('1.0', 'utf-8');

        $w->startElement('TaxInvoiceBulk');
        $w->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $w->writeAttribute('xsi:noNamespaceSchemaLocation', 'TaxInvoice.xsd');
        self::element($w, 'TIN', $tin);
        $w->startElement('ListOfTaxInvoice');
        foreach ($invoices as $inv) {
            self::invoice($w, $inv);
        }
        $w->endElement();
        $w->endElement();
        $w->endDocument();

        // libxml menulis "UTF-8"; contoh DJP memakai "utf-8"
        return preg_replace('/^(<\\?xml version="1.0" encoding=")UTF-8"/', '$1utf-8"', $w->outputMemory(), 1);
    }

    private static function invoice(NativeXmlWriter $w, TaxInvoice $inv): void
    {
        $w->startElement('TaxInvoice');
        $fields = [
            'TaxInvoiceDate' => $inv->date,
            'TaxInvoiceOpt' => $inv->opt,
            'TrxCode' => $inv->trxCode,
            'AddInfo' => $inv->addInfo,
            'CustomDoc' => $inv->customDoc,
            'CustomDocMonthYear' => $inv->customDocMonthYear,
            'RefDesc' => $inv->refDesc,
            'FacilityStamp' => $inv->facilityStamp,
            'SellerIDTKU' => $inv->sellerIdtku,
            'BuyerTin' => $inv->buyerTin,
            'BuyerDocument' => $inv->buyerDocument,
            'BuyerCountry' => $inv->buyerCountry,
            'BuyerDocumentNumber' => $inv->buyerDocumentNumber,
            'BuyerName' => $inv->buyerName,
            'BuyerAdress' => $inv->buyerAddress, // ejaan "Adress" mengikuti skema DJP
            'BuyerEmail' => $inv->buyerEmail,
            'BuyerIDTKU' => $inv->buyerIdtku,
        ];
        foreach ($fields as $name => $value) {
            self::element($w, $name, $value);
        }

        $w->startElement('ListOfGoodService');
        foreach ($inv->items as $item) {
            self::item($w, $item, $inv->trxCode);
        }
        $w->endElement();
        $w->endElement();
    }

    private static function item(NativeXmlWriter $w, GoodService $g, string $trxCode): void
    {
        // angka manual sudah diperiksa Validator (harus sama dengan rumus untuk kode 01/04/09)
        $a = $g->manual ?? Calculator::lineAmounts($g, $trxCode);

        $w->startElement('GoodService');
        $fields = [
            'Opt' => $g->opt,
            'Code' => $g->code,
            'Name' => $g->name,
            'Unit' => $g->unit,
            'Price' => $g->price->toXml(),
            'Qty' => $g->qty->toXml(),
            'TotalDiscount' => $g->discount->toXml(),
            'TaxBase' => $a->taxBase->toXml(),
            'OtherTaxBase' => $a->otherTaxBase->toXml(),
            'VATRate' => Calculator::vatRate($g, $trxCode)->toXml(),
            'VAT' => $a->vat->toXml(),
            'STLGRate' => $g->stlgRate->toXml(),
            'STLG' => $a->stlg->toXml(),
        ];
        foreach ($fields as $name => $value) {
            self::element($w, $name, $value);
        }
        $w->endElement();
    }

    /** Elemen kosong ditulis self-closing (<RefDesc/>) seperti contoh DJP; writeElement akan menulis <RefDesc></RefDesc>. */
    private static function element(NativeXmlWriter $w, string $name, string $value): void
    {
        if ($value === '') {
            $w->startElement($name);
            $w->endElement();

            return;
        }
        $w->writeElement($name, $value);
    }
}
