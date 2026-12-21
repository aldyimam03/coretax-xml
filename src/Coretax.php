<?php

declare(strict_types=1);

namespace CoretaxXml;

final class Coretax
{
    /** Mulai file impor Faktur Pajak Keluaran untuk penjual dengan NPWP/NIK (16 digit). */
    public static function taxInvoices(string $npwp): TaxInvoiceBulk
    {
        return new TaxInvoiceBulk($npwp);
    }
}
