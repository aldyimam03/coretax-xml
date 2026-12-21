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
        if (!preg_match('/^\d{16}$/D', $tin)) {
            $errors[] = self::tinMessage('TIN penjual', $tin);
        }

        $count = count($invoices);
        if ($count === 0) {
            $errors[] = 'Tidak ada faktur untuk ditulis.';
        }
        if ($count > self::MAX_INVOICES) {
            $errors[] = sprintf('Jumlah faktur (%d) melebihi batas 1.000 per file.', $count);
        }

        $seen = [];
        foreach (array_values($invoices) as $i => $invoice) {
            $no = $i + 1;
            $id = spl_object_id($invoice);
            if (isset($seen[$id])) {
                $errors[] = "Faktur ke-{$no}: objek faktur yang sama sudah ditambahkan sebagai faktur ke-{$seen[$id]}.";
                continue;
            }
            $seen[$id] = $no;
            array_push($errors, ...self::invoice($no, $invoice));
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
        if ($inv->opt !== 'Normal') {
            $e[] = "{$p}: TaxInvoiceOpt \"{$inv->opt}\" tidak didukung (hanya Normal).";
        }
        if (!preg_match('/^\d{2}$/D', $inv->trxCode)) {
            $e[] = "{$p}: kode transaksi \"{$inv->trxCode}\" harus 2 digit.";
        }
        if (!preg_match('/^\d{22}$/D', $inv->sellerIdtku)) {
            $e[] = "{$p}: ID TKU penjual \"{$inv->sellerIdtku}\" harus 22 digit.";
        }
        if (!preg_match('/^\d{22}$/D', $inv->buyerIdtku)) {
            $e[] = "{$p}: ID TKU pembeli \"{$inv->buyerIdtku}\" harus 22 digit.";
        }
        if ($inv->buyerDocument === 'TIN' && !preg_match('/^\d{16}$/D', $inv->buyerTin)) {
            $e[] = $p . ': ' . self::tinMessage('TIN pembeli', $inv->buyerTin);
        }

        $texts = [
            'AddInfo' => $inv->addInfo, 'CustomDoc' => $inv->customDoc, 'RefDesc' => $inv->refDesc,
            'FacilityStamp' => $inv->facilityStamp, 'BuyerName' => $inv->buyerName,
            'BuyerAdress' => $inv->buyerAddress, 'BuyerEmail' => $inv->buyerEmail,
            'BuyerDocumentNumber' => $inv->buyerDocumentNumber,
            'TaxInvoiceOpt' => $inv->opt, 'CustomDocMonthYear' => $inv->customDocMonthYear,
            'BuyerDocument' => $inv->buyerDocument, 'BuyerCountry' => $inv->buyerCountry,
        ];
        if ($inv->buyerDocument !== 'TIN') {
            $texts['BuyerTin'] = $inv->buyerTin;
        }
        foreach ($texts as $field => $value) {
            $problem = self::xmlProblem($value);
            if ($problem !== null) {
                $e[] = "{$p}: {$field} {$problem}.";
            }
        }

        if ($inv->items === []) {
            $e[] = "{$p}: tidak ada barang/jasa.";
        }
        foreach ($inv->items as $j => $item) {
            $ip = "{$p}, barang ke-" . ($j + 1);
            if (!$item instanceof GoodService) {
                $e[] = "{$ip}: bukan objek GoodService.";
                continue;
            }
            array_push($e, ...self::item($ip, $item));
        }

        return $e;
    }

    /** @return list<string> */
    private static function item(string $p, GoodService $g): array
    {
        $e = [];
        $zero = Decimal::of(0);

        foreach (['nama' => $g->name, 'satuan' => $g->unit, 'kode' => $g->code, 'opt' => $g->opt] as $label => $text) {
            $problem = self::xmlProblem($text);
            if ($problem !== null) {
                $e[] = "{$p}: {$label} {$problem}.";
            }
        }
        if (!in_array($g->opt, ['A', 'B'], true)) {
            $e[] = "{$p}: opt \"{$g->opt}\" harus A (barang) atau B (jasa).";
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
        foreach (['harga' => $g->price, 'qty' => $g->qty, 'diskon' => $g->discount, 'tarif PPnBM' => $g->stlgRate] as $label => $value) {
            if ($value->scale() > Decimal::XML_SCALE) {
                $e[] = sprintf('%s: %s (%s) maksimal %d desimal.', $p, $label, $value, Decimal::XML_SCALE);
            }
        }
        // bandingkan nilai eksak, bukan hasil pembulatan toXml(): 12.001 bukan 12
        $rateOk = array_filter(self::ALLOWED_VAT_RATES, fn (string $r): bool => $g->vatRate->compare(Decimal::of($r)) === 0);
        if ($rateOk === []) {
            $e[] = sprintf('%s: tarif PPN %s tidak didukung (hanya 0 atau 11).', $p, $g->vatRate);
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
                if ($manual->compare($computed) !== 0) {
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

    /** Alasan teks tidak boleh masuk XML 1.0, atau null bila aman. */
    private static function xmlProblem(string $s): ?string
    {
        if (preg_match('//u', $s) !== 1) {
            return 'bukan UTF-8 yang valid';
        }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x{FFFE}\x{FFFF}]/u', $s) === 1) {
            return 'mengandung karakter kontrol yang tidak valid untuk XML';
        }

        return null;
    }
}
