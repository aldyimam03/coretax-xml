<?php

declare(strict_types=1);

namespace CoretaxXml;

final class LineAmounts
{
    public function __construct(
        public readonly Decimal $taxBase,
        public readonly Decimal $otherTaxBase,
        public readonly Decimal $vat,
        public readonly Decimal $stlg,
    ) {
    }
}
