<?php

declare(strict_types=1);

namespace CoretaxXml\Tests\Laravel;

use CoretaxXml\Coretax as CoreCoretax;
use CoretaxXml\Laravel\CoretaxServiceProvider;
use CoretaxXml\Laravel\Facades\Coretax;
use CoretaxXml\TaxInvoice;
use Orchestra\Testbench\TestCase;

final class FacadeTest extends TestCase
{
    private const TIN = '1091031210912281';
    private const IDTKU = '1091031210912281000000';

    protected function getPackageProviders($app): array
    {
        return [CoretaxServiceProvider::class];
    }

    private function invoice(): TaxInvoice
    {
        return TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, name: 'PT Contoh')
            ->item(name: 'Barang', unit: 'UM.0001', price: 15000, qty: 200, discount: 100000);
    }

    public function test_facade_menghasilkan_xml_yang_sama_dengan_inti(): void
    {
        $viaFacade = Coretax::taxInvoices(self::TIN)->add($this->invoice())->toXml();
        $viaCore = CoreCoretax::taxInvoices(self::TIN)->add($this->invoice())->toXml();

        $this->assertSame($viaCore, $viaFacade);
        $this->assertStringContainsString('<TIN>' . self::TIN . '</TIN>', $viaFacade);
    }

    public function test_coretax_terdaftar_sebagai_singleton(): void
    {
        $this->assertSame($this->app->make(CoreCoretax::class), $this->app->make(CoreCoretax::class));
    }
}
