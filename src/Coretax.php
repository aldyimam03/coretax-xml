<?php

declare(strict_types=1);

namespace CoretaxXml;

use DateTimeImmutable;

final class Coretax
{
    /** Template DJP yang menjadi dasar aturan di library ini. */
    public const TEMPLATE_VERSION = 'Sample Faktur PK Template v1.6.1 (Converter e-Faktur Coretax v1.6)';

    /** Tanggal terakhir aturan DJP di library ini ditinjau (YYYY-MM-DD). Diperbarui tiap rilis yang meninjau ulang template DJP. */
    public const RULES_REVIEWED = '2026-12-21';

    /** Mulai file impor Faktur Pajak Keluaran untuk penjual dengan NPWP/NIK (16 digit). */
    public static function taxInvoices(string $npwp): TaxInvoiceBulk
    {
        return new TaxInvoiceBulk($npwp);
    }

    /**
     * Berapa hari sejak aturan DJP di versi library ini terakhir ditinjau. Hanya informasi lokal:
     * tidak ada koneksi internet dan tidak memblokir apa pun. Aplikasi boleh memakainya untuk
     * mengingatkan pengguna agar memperbarui library (mis. bila lebih dari 180 hari).
     */
    public static function rulesReviewAgeDays(?DateTimeImmutable $now = null): int
    {
        $reviewed = new DateTimeImmutable(self::RULES_REVIEWED);
        $now ??= new DateTimeImmutable();

        return max(0, (int) $reviewed->diff($now)->format('%r%a'));
    }
}
