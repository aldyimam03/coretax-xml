<?php

declare(strict_types=1);

namespace CoretaxXml\Examples;

use CoretaxXml\Coretax;
use CoretaxXml\TaxInvoice;

/**
 * Membuat contoh XML yang ada di folder ini. DATA DUMMY: NPWP/ID TKU adalah contoh resmi DJP,
 * bukan milik siapa pun. Jangan diimpor ke Coretax apa adanya.
 *
 * @return array<string, string> nama file => isi XML
 */
function build(): array
{
    $npwp = '1091031210912281';
    $idtku = '1091031210912281000000';

    $kode04 = Coretax::taxInvoices($npwp)->add(
        TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller($idtku)
            ->buyer(tin: $npwp, idtku: $idtku, name: 'PT Pembeli Contoh', address: 'Jl. Contoh No. 1, Jakarta', email: 'pembeli@contoh.id')
            ->item(name: 'Barang ABC', unit: 'UM.0002', price: 12000000, qty: 10)
            ->item(name: 'Jasa Konsultasi', unit: 'UM.0033', price: 1234567, qty: 1, opt: 'B'),
    )->toXml();

    $paspor = Coretax::taxInvoices($npwp)->add(
        TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller($idtku)
            ->buyerWithoutTin(document: 'Passport', documentNumber: 'A1234567', country: 'SGP', name: 'John Tan', address: 'Orchard Road, Singapore')
            ->item(name: 'Barang ABC', unit: 'UM.0021', price: 1000000, qty: 2),
    )->toXml();

    return [
        'faktur-kode-04.xml' => $kode04,
        'faktur-pembeli-paspor.xml' => $paspor,
    ];
}
