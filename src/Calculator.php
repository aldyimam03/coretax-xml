<?php

declare(strict_types=1);

namespace CoretaxXml;

final class Calculator
{
    /** Pembulatan komersial (half-up) ke 2 desimal, sesuai sheet Keterangan template DJP. */
    public const ROUND_SCALE = Decimal::XML_SCALE;

    /** Kode transaksi "DPP Nilai Lain": DPP = 11/12 dari harga, tarif PPN 12. */
    public const DPP_NILAI_LAIN_CODE = '04';

    /** Tarif PPN yang dipakai: yang diisi eksplisit, atau default 12 (kode 04) / 11 (lainnya). */
    public static function vatRate(GoodService $g, string $trxCode): Decimal
    {
        return $g->vatRate ?? Decimal::of($trxCode === self::DPP_NILAI_LAIN_CODE ? 12 : 11);
    }

    /** Rumus mengikuti template Excel DJP (Sample Faktur PK Template v1.6.1). */
    public static function lineAmounts(GoodService $g, string $trxCode): LineAmounts
    {
        $taxBase = $g->price->mul($g->qty)->sub($g->discount)->round(self::ROUND_SCALE);
        $otherTaxBase = $trxCode === self::DPP_NILAI_LAIN_CODE
            ? $taxBase->mul(Decimal::of(11))->div(Decimal::of(12))->round(self::ROUND_SCALE)
            : $taxBase;

        return new LineAmounts(
            $taxBase,
            $otherTaxBase,
            self::vatRate($g, $trxCode)->percentOf($otherTaxBase)->round(self::ROUND_SCALE),
            $g->stlgRate->percentOf($otherTaxBase)->round(self::ROUND_SCALE), // PPnBM atas DPP Nilai Lain
        );
    }
}
