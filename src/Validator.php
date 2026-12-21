<?php

declare(strict_types=1);

namespace CoretaxXml;

use DateTimeImmutable;

final class Validator
{
    public const MAX_INVOICES = 1000;

    /** Tarif PPN yang boleh diisi. */
    private const ALLOWED_VAT_RATES = ['0', '11', '12'];

    /** Jenis ID pembeli (sheet REF-General): NPWP, NIK, paspor, dokumen lainnya. */
    private const BUYER_DOCUMENTS = ['TIN', 'National ID', 'Passport', 'Other ID'];

    /** Kode transaksi yang PPN-nya wajib sama dengan rumus (DJP, sheet Keterangan); kode lain boleh diisi nilai lain. */
    private const STRICT_AMOUNT_CODES = ['01', '04', '09'];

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
        if ($date === false || $date->format('Y-m-d') !== $inv->date || (int) $date->format('Y') < 1900) {
            $e[] = sprintf('%s: tanggal "%s" tidak valid, gunakan format YYYY-MM-DD (tahun minimal 1900).', $p, Safe::text($inv->date));
        }
        if ($inv->opt !== 'Normal') {
            $e[] = sprintf('%s: TaxInvoiceOpt "%s" tidak didukung (hanya Normal).', $p, Safe::text($inv->opt));
        }
        if (!preg_match('/^\d{2}$/D', $inv->trxCode)) {
            $e[] = sprintf('%s: kode transaksi "%s" harus 2 digit.', $p, Safe::text($inv->trxCode));
        }
        if (!preg_match('/^\d{22}$/D', $inv->sellerIdtku)) {
            $e[] = sprintf('%s: ID TKU penjual "%s" harus 22 digit.', $p, Safe::text($inv->sellerIdtku));
        }
        array_push($e, ...self::buyer($p, $inv));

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

        if ($inv->customDocMonthYear !== '' && !preg_match('/^(0[1-9]|1[0-2])(19\d{2}|2\d{3})$/D', $inv->customDocMonthYear)) {
            $e[] = sprintf('%s: CustomDocMonthYear "%s" harus bulan+tahun MMYYYY (mis. 122024).', $p, Safe::text($inv->customDocMonthYear));
        }
        if ($inv->buyerEmail !== '' && !preg_match('/^[^\s@,;]+@[^\s@,;.]+(\.[^\s@,;.]+)+$/D', $inv->buyerEmail)) {
            $e[] = sprintf('%s: BuyerEmail "%s" bukan format email.', $p, Safe::text($inv->buyerEmail));
        }

        if ($inv->items === []) {
            $e[] = "{$p}: tidak ada barang/jasa.";
        }
        foreach (array_values($inv->items) as $j => $item) {
            $ip = "{$p}, barang ke-" . ($j + 1);
            if (!$item instanceof GoodService) {
                $e[] = "{$ip}: bukan objek GoodService.";
                continue;
            }
            array_push($e, ...self::item($ip, $item, $inv->trxCode));
        }

        return $e;
    }

    /**
     * Aturan pembeli dari sheet Keterangan template DJP: ber-TIN pakai NPWP 16 digit dan ID TKU 22 digit;
     * selain TIN, NPWP/NIK diisi 16 nol, ID TKU 000000, dan nomor dokumen wajib.
     *
     * @return list<string>
     */
    private static function buyer(string $p, TaxInvoice $inv): array
    {
        $e = [];
        if (!in_array($inv->buyerDocument, self::BUYER_DOCUMENTS, true)) {
            $e[] = sprintf('%s: jenis ID pembeli "%s" tidak dikenal (%s).', $p, Safe::text($inv->buyerDocument), implode(', ', self::BUYER_DOCUMENTS));
        } elseif ($inv->buyerDocument === 'TIN') {
            if (!preg_match('/^\d{16}$/D', $inv->buyerTin)) {
                $e[] = $p . ': ' . self::tinMessage('TIN pembeli', $inv->buyerTin);
            }
            if (!preg_match('/^\d{22}$/D', $inv->buyerIdtku)) {
                $e[] = sprintf('%s: ID TKU pembeli "%s" harus 22 digit.', $p, Safe::text($inv->buyerIdtku));
            }
        } else {
            if ($inv->buyerTin !== '0000000000000000') {
                $e[] = "{$p}: NPWP/NIK pembeli harus 0000000000000000 untuk jenis ID {$inv->buyerDocument}.";
            }
            if ($inv->buyerIdtku !== '000000') {
                $e[] = "{$p}: ID TKU pembeli harus 000000 untuk jenis ID {$inv->buyerDocument}.";
            }
            if (self::isBlank($inv->buyerDocumentNumber)) {
                $e[] = "{$p}: nomor dokumen pembeli wajib diisi untuk jenis ID {$inv->buyerDocument}.";
            }
        }
        if (!CountryCodes::isValid($inv->buyerCountry)) {
            $e[] = sprintf('%s: kode negara pembeli "%s" tidak ada di referensi DJP (Indonesia = IDN).', $p, Safe::text($inv->buyerCountry));
        }

        return $e;
    }

    /** @return list<string> */
    private static function item(string $p, GoodService $g, string $trxCode): array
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
            $e[] = sprintf('%s: opt "%s" harus A (barang) atau B (jasa).', $p, Safe::text($g->opt));
        }
        if (self::isBlank($g->name)) {
            $e[] = "{$p}: nama barang wajib diisi.";
        }
        if (!preg_match('/^UM\.\d{4}$/D', $g->unit)) {
            $e[] = sprintf('%s: satuan "%s" harus berformat UM.nnnn (mis. UM.0021 = Piece).', $p, Safe::text($g->unit));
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
        if ($gross->integerDigits() > Decimal::MAX_INT_DIGITS) {
            $e[] = sprintf('%s: harga × qty melebihi %d digit.', $p, Decimal::MAX_INT_DIGITS);
        }
        foreach (['harga' => $g->price, 'qty' => $g->qty, 'diskon' => $g->discount, 'tarif PPnBM' => $g->stlgRate] as $label => $value) {
            if ($value->scale() > Decimal::XML_SCALE) {
                $e[] = sprintf('%s: %s (%s) maksimal %d desimal.', $p, $label, $value, Decimal::XML_SCALE);
            }
        }
        // bandingkan nilai eksak, bukan hasil pembulatan toXml(): 12.001 bukan 12
        $rate = Calculator::vatRate($g, $trxCode);
        $rateOk = array_filter(self::ALLOWED_VAT_RATES, fn (string $r): bool => $rate->compare(Decimal::of($r)) === 0);
        if ($rateOk === []) {
            $e[] = sprintf('%s: tarif PPN %s tidak didukung (hanya 0, 11, atau 12).', $p, $rate);
        } elseif ($trxCode === Calculator::DPP_NILAI_LAIN_CODE && $rate->compare(Decimal::of(12)) !== 0) {
            $e[] = sprintf('%s: kode transaksi 04 (DPP Nilai Lain) memakai tarif PPN 12, bukan %s.', $p, $rate);
        }
        if ($g->stlgRate->isNegative() || $g->stlgRate->compare(Decimal::of(100)) > 0) {
            $e[] = "{$p}: tarif PPnBM harus antara 0 dan 100.";
        }
        if ($e !== []) {
            return $e;
        }

        if ($g->manual === null) {
            return $e;
        }

        $computed = in_array($trxCode, self::STRICT_AMOUNT_CODES, true) ? Calculator::lineAmounts($g, $trxCode) : null;
        $pairs = [
            'TaxBase' => [$g->manual->taxBase, $computed?->taxBase],
            'OtherTaxBase' => [$g->manual->otherTaxBase, $computed?->otherTaxBase],
            'VAT' => [$g->manual->vat, $computed?->vat],
            'STLG' => [$g->manual->stlg, $computed?->stlg],
        ];
        foreach ($pairs as $label => [$manual, $expected]) {
            if ($manual->isNegative()) {
                $e[] = sprintf('%s: angka manual %s (%s) tidak boleh negatif.', $p, $label, $manual);
            } elseif ($manual->scale() > Decimal::XML_SCALE) {
                $e[] = sprintf('%s: angka manual %s (%s) maksimal %d desimal.', $p, $label, $manual, Decimal::XML_SCALE);
            } elseif ($expected !== null && $manual->compare($expected) !== 0) {
                $e[] = sprintf(
                    '%s: angka manual %s (%s) tidak sama dengan hasil hitung (%s).',
                    $p, $label, $manual->toXml(), $expected->toXml(),
                );
            }
        }

        return $e;
    }

    /** Kosong atau hanya spasi (termasuk spasi Unicode seperti NBSP) dan karakter tak tampak. */
    private static function isBlank(string $s): bool
    {
        return preg_match('/^[\s\p{Z}\p{C}]*$/u', $s) === 1;
    }

    private static function tinMessage(string $label, string $value): string
    {
        return sprintf('%s "%s" tidak valid: harus 16 digit angka, tulis 16 digit tanpa pemisah (titik, strip, atau spasi).', $label, Safe::text($value));
    }

    /** Alasan teks tidak boleh masuk XML 1.0, atau null bila aman. */
    private static function xmlProblem(string $s): ?string
    {
        if (preg_match('//u', $s) !== 1) {
            return 'bukan UTF-8 yang valid';
        }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x{7F}-\x{9F}\x{FFFE}\x{FFFF}]/u', $s) === 1) {
            return 'mengandung karakter kontrol yang tidak valid untuk XML';
        }

        return null;
    }
}
