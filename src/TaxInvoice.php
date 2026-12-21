<?php

declare(strict_types=1);

namespace CoretaxXml;

final class TaxInvoice
{
    public string $sellerIdtku = '';
    public string $buyerTin = '';
    public string $buyerIdtku = '';
    public string $buyerDocument = 'TIN';
    public string $buyerCountry = 'IDN';
    public string $buyerDocumentNumber = '';
    public string $buyerName = '';
    public string $buyerAddress = '';
    public string $buyerEmail = '';

    /** @var list<GoodService> */
    public array $items = [];

    private function __construct(
        public readonly string $date,
        public readonly string $trxCode,
        public readonly string $opt,
        public readonly string $addInfo,
        public readonly string $customDoc,
        public readonly string $customDocMonthYear,
        public readonly string $refDesc,
        public readonly string $facilityStamp,
    ) {
    }

    public static function make(
        string $date,
        string $trxCode,
        string $opt = 'Normal',
        string $addInfo = '',
        string $customDoc = '',
        string $customDocMonthYear = '',
        string $refDesc = '',
        string $facilityStamp = '',
    ): self {
        return new self($date, $trxCode, $opt, $addInfo, $customDoc, $customDocMonthYear, $refDesc, $facilityStamp);
    }

    public function seller(string $idtku): self
    {
        $this->sellerIdtku = $idtku;

        return $this;
    }

    public function buyer(
        string $tin,
        string $idtku,
        string $document = 'TIN',
        string $country = 'IDN',
        string $documentNumber = '',
        string $name = '',
        string $address = '',
        string $email = '',
    ): self {
        $this->buyerTin = $tin;
        $this->buyerIdtku = $idtku;
        $this->buyerDocument = $document;
        $this->buyerCountry = $country;
        $this->buyerDocumentNumber = $documentNumber;
        $this->buyerName = $name;
        $this->buyerAddress = $address;
        $this->buyerEmail = $email;

        return $this;
    }

    /**
     * Pembeli tanpa NPWP (National ID, Passport, Other ID): NPWP/NIK diisi 16 nol dan ID TKU 000000 (aturan DJP).
     */
    public function buyerWithoutTin(
        string $document,
        string $documentNumber,
        string $country,
        string $name,
        string $address = '',
        string $email = '',
    ): self {
        return $this->buyer('0000000000000000', '000000', $document, $country, $documentNumber, $name, $address, $email);
    }

    public function item(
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
        $this->items[] = GoodService::make($name, $unit, $price, $qty, $discount, $vatRate, $stlgRate, $opt, $code);

        return $this;
    }

    /** Tambah barang yang sudah dibuat (mis. dengan angka manual). */
    public function addItem(GoodService $item): self
    {
        $this->items[] = $item;

        return $this;
    }
}
