<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use PHPUnit\Framework\TestCase;

final class SmokeTest extends TestCase
{
    public function test_fixture_djp_ada(): void
    {
        $this->assertFileExists(__DIR__ . '/fixtures/sample-faktur-pk-v1.4.xml');
        $this->assertTrue(extension_loaded('bcmath'));
    }
}
