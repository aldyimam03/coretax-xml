<?php

declare(strict_types=1);

namespace CoretaxXml;

final class GoodService
{
    private function __construct(
        public readonly string $opt,
        public readonly string $code,
        public readonly string $name,
        public readonly string $unit,
        public readonly Decimal $price,
        public readonly Decimal $qty,
        public readonly Decimal $discount,
        public readonly ?Decimal $vatRate,
        public readonly Decimal $stlgRate,
        public readonly ?LineAmounts $manual = null,
    ) {
    }

    public static function make(
        string $name,
        string $unit,
        string|int $price,
        string|int $qty,
        string|int $discount = 0,
        string|int|null $vatRate = null,
        string|int $stlgRate = 0,
        string $opt = 'A',
        string $code = '000000',
    ): self {
        return new self(
            $opt,
            $code,
            $name,
            $unit,
            Decimal::of($price),
            Decimal::of($qty),
            Decimal::of($discount),
            $vatRate === null ? null : Decimal::of($vatRate),
            Decimal::of($stlgRate),
        );
    }

    /** Angka dari sistem akuntansi sendiri; Validator membandingkannya dengan hasil hitung. */
    public function withAmounts(string|int $taxBase, string|int $otherTaxBase, string|int $vat, string|int $stlg): self
    {
        return new self(
            $this->opt,
            $this->code,
            $this->name,
            $this->unit,
            $this->price,
            $this->qty,
            $this->discount,
            $this->vatRate,
            $this->stlgRate,
            new LineAmounts(
                Decimal::of($taxBase),
                Decimal::of($otherTaxBase),
                Decimal::of($vat),
                Decimal::of($stlg),
            ),
        );
    }
}
