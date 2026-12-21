<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../examples/examples.php';

/** Menjaga contoh XML di folder examples/ tetap sama dengan hasil library saat ini. */
final class ExamplesTest extends TestCase
{
    public function test_contoh_xml_di_repo_sama_dengan_hasil_library(): void
    {
        $contoh = \CoretaxXml\Examples\build();
        $this->assertNotSame([], $contoh);

        foreach ($contoh as $file => $xml) {
            $path = __DIR__ . '/../examples/' . $file;
            $this->assertFileExists($path, "jalankan: php examples/generate.php");
            $this->assertSame(
                str_replace("\r\n", "\n", $xml),
                str_replace("\r\n", "\n", (string) file_get_contents($path)),
                "{$file} usang; jalankan: php examples/generate.php",
            );
        }
    }

    public function test_contoh_kode_04_memuat_angka_dpp_nilai_lain_yang_benar(): void
    {
        $xml = \CoretaxXml\Examples\build()['faktur-kode-04.xml'];

        $this->assertStringContainsString('<OtherTaxBase>110000000</OtherTaxBase>', $xml);
        $this->assertStringContainsString('<VAT>13200000</VAT>', $xml);
        $this->assertStringContainsString('<OtherTaxBase>1131686.42</OtherTaxBase>', $xml);
        $this->assertStringContainsString('<VAT>135802.37</VAT>', $xml);
    }
}
