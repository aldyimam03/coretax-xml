<?php

declare(strict_types=1);

namespace CoretaxXml;

final class TaxInvoiceBulk
{
    /** @var list<TaxInvoice> */
    private array $invoices = [];

    public function __construct(private readonly string $tin)
    {
    }

    public function add(TaxInvoice $invoice): self
    {
        $this->invoices[] = $invoice;

        return $this;
    }

    /** @return list<string> pesan error; kosong bila valid */
    public function validate(): array
    {
        return Validator::validate($this->tin, $this->invoices);
    }

    /** @throws ValidationException bila ada data yang tidak valid */
    public function toXml(): string
    {
        $errors = $this->validate();
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return XmlWriter::write($this->tin, $this->invoices);
    }
}
