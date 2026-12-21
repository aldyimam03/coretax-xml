<?php

declare(strict_types=1);

namespace CoretaxXml\Laravel\Facades;

use CoretaxXml\Coretax as Core;
use CoretaxXml\TaxInvoiceBulk;
use Illuminate\Support\Facades\Facade;

/**
 * @method static TaxInvoiceBulk taxInvoices(string $npwp)
 *
 * @see Core
 */
final class Coretax extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Core::class;
    }
}
