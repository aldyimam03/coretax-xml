<?php

declare(strict_types=1);

namespace CoretaxXml;

final class Calculator
{
    /** Pembulatan sementara (half-up, 2 desimal); verifikasi dengan impor nyata ke Coretax. */
    public const ROUND_SCALE = Decimal::XML_SCALE;

    public static function lineAmounts(GoodService $g): LineAmounts
    {
        // shortcut: DPP Nilai Lain (tarif 12) belum didukung, upgrade setelah aturan DJP terkonfirmasi
        if ($g->vatRate->compare(Decimal::of(12)) === 0) {
            throw new UnsupportedTaxMode('Tarif PPN 12 (DPP Nilai Lain) belum didukung versi ini.');
        }

        $taxBase = $g->price->mul($g->qty)->sub($g->discount)->round(self::ROUND_SCALE);
        $otherTaxBase = $taxBase;

        return new LineAmounts(
            $taxBase,
            $otherTaxBase,
            $g->vatRate->percentOf($otherTaxBase)->round(self::ROUND_SCALE),
            $g->stlgRate->percentOf($taxBase)->round(self::ROUND_SCALE),
        );
    }
}
