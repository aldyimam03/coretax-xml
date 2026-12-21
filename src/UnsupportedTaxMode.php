<?php

declare(strict_types=1);

namespace CoretaxXml;

use RuntimeException;

/** Kombinasi tarif/DPP yang belum didukung v1 (mis. DPP Nilai Lain dengan tarif 12). */
final class UnsupportedTaxMode extends RuntimeException
{
}
