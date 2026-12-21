<?php

declare(strict_types=1);

namespace CoretaxXml;

use DateTimeImmutable;

final class Validator
{
    public const MAX_INVOICES = 1000;

    /** Tarif PPN yang boleh diisi; 12 lolos di sini tapi dilaporkan "belum didukung" oleh Calculator. */
    private const ALLOWED_VAT_RATES = ['0', '11', '12'];

    /**
     * @param list<TaxInvoice> $invoices
     * @return list<string> pesan error; kosong bila valid
     */
    public static function validate(string $tin, array $invoices): array
    {
        $errors = [];
        if (!preg_match('/^\d{16}$/', $tin)) {
            $errors[] = self::tinMessage('TIN penjual', $tin);
        }

        $count = count($invoices);
        if ($count === 0) {
            $errors[] = 'Tidak ada faktur untuk ditulis.';
        }
        if ($count > self::MAX_INVOICES) {
            $errors[] = sprintf('Jumlah faktur (%d) melebihi batas 1.000 per file.', $count);
        }

        foreach (array_values($invoices) as $i => $invoice) {
            array_push($errors, ...self::invoice($i + 1, $invoice));
        }

        return $errors;
    }

    /** @return list<string> */
    private static function invoice(int $no, TaxInvoice $inv): array
    {
        $p = "Faktur ke-{$no}";
        $e = [];

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $inv->date);
        if ($date === false || $date->format('Y-m-d') !== $inv->date) {
            $e[] = "{$p}: tanggal \"{$inv->date}\" tidak valid, gunakan format YYYY-MM-DD.";
        }
        if (!preg_match('/^\d{2}$/', $inv->trxCode)) {
            $e[] = "{$p}: kode transaksi \"{$inv->trxCode}\" harus 2 digit.";
        }
        if (!preg_match('/^\d{22}$/', $inv->sellerIdtku)) {
            $e[] = "{$p}: ID TKU penjual \"{$inv->sellerIdtku}\" harus 22 digit.";
        }
        if (!preg_match('/^\d{22}$/', $inv->buyerIdtku)) {
            $e[] = "{$p}: ID TKU pembeli \"{$inv->buyerIdtku}\" harus 22 digit.";
        }
        if ($inv->buyerDocument === 'TIN' && !preg_match('/^\d{16}$/', $inv->buyerTin)) {
            $e[] = $p . ': ' . self::tinMessage('TIN pembeli', $inv->buyerTin);
        }

        $texts = [
            'AddInfo' => $inv->addInfo, 'CustomDoc' => $inv->customDoc, 'RefDesc' => $inv->refDesc,
            'FacilityStamp' => $inv->facilityStamp, 'BuyerName' => $inv->buyerName,
            'BuyerAdress' => $inv->buyerAddress, 'BuyerEmail' => $inv->buyerEmail,
            'BuyerDocumentNumber' => $inv->buyerDocumentNumber,
        ];
        foreach ($texts as $field => $value) {
            if (self::hasInvalidXmlChars($value)) {
                $e[] = "{$p}: {$field} mengandung karakter kontrol yang tidak valid untuk XML.";
            }
        }

        if ($inv->items === []) {
            $e[] = "{$p}: tidak ada barang/jasa.";
        }
        foreach ($inv->items as $j => $item) {
            array_push($e, ...self::item("{$p}, barang ke-" . ($j + 1), $item));
        }

        return $e;
    }

    /** @return list<string> */
    private static function item(string $p, GoodService $g): array
    {
        $e = [];
        $zero = Decimal::of(0);

        if (self::hasInvalidXmlChars($g->name) || self::hasInvalidXmlChars($g->unit) || self::hasInvalidXmlChars($g->code)) {
            $e[] = "{$p}: nama/satuan/kode mengandung karakter kontrol yang tidak valid untuk XML.";
        }
        if ($g->price->compare($zero) <= 0) {
            $e[] = "{$p}: harga harus lebih dari 0.";
        }
        if ($g->qty->compare($zero) <= 0) {
            $e[] = "{$p}: qty harus lebih dari 0.";
        }
        if ($g->discount->isNegative()) {
            $e[] = "{$p}: diskon tidak boleh negatif.";
        }
        $gross = $g->price->mul($g->qty);
        if ($g->discount->compare($gross) > 0) {
            $e[] = sprintf('%s: diskon (%s) melebihi harga × qty (%s).', $p, $g->discount->toXml(), $gross->toXml());
        }
        if (!in_array($g->vatRate->toXml(), self::ALLOWED_VAT_RATES, true)) {
            $e[] = sprintf('%s: tarif PPN %s tidak didukung (hanya 0 atau 11).', $p, $g->vatRate->toXml());
        }
        if ($g->stlgRate->isNegative() || $g->stlgRate->compare(Decimal::of(100)) > 0) {
            $e[] = "{$p}: tarif PPnBM harus antara 0 dan 100.";
        }
        if ($e !== []) {
            return $e;
        }

        try {
            $a = Calculator::lineAmounts($g);
        } catch (UnsupportedTaxMode $ex) {
            return ["{$p}: " . $ex->getMessage()];
        }

        if ($g->manual !== null) {
            $pairs = [
                'TaxBase' => [$g->manual->taxBase, $a->taxBase],
                'OtherTaxBase' => [$g->manual->otherTaxBase, $a->otherTaxBase],
                'VAT' => [$g->manual->vat, $a->vat],
                'STLG' => [$g->manual->stlg, $a->stlg],
            ];
            foreach ($pairs as $label => [$manual, $computed]) {
                if ($manual->round(Calculator::ROUND_SCALE)->compare($computed) !== 0) {
                    $e[] = sprintf(
                        '%s: angka manual %s (%s) tidak sama dengan hasil hitung (%s).',
                        $p, $label, $manual->toXml(), $computed->toXml(),
                    );
                }
            }
        }

        return $e;
    }

    private static function tinMessage(string $label, string $value): string
    {
        return sprintf('%s "%s" tidak valid: harus 16 digit angka, tulis 16 digit tanpa pemisah (titik, strip, atau spasi).', $label, $value);
    }

    /** Karakter kontrol yang dilarang XML 1.0, atau UTF-8 rusak (preg_match mengembalikan false). */
    private static function hasInvalidXmlChars(string $s): bool
    {
        return preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', $s) !== 0;
    }
}
