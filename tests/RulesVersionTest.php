<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use CoretaxXml\Coretax;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class RulesVersionTest extends TestCase
{
    public function test_versi_template_dan_tanggal_tinjauan_tercatat(): void
    {
        $this->assertStringContainsString('v1.6.1', Coretax::TEMPLATE_VERSION);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', Coretax::RULES_REVIEWED);
    }

    public function test_umur_tinjauan_dalam_hari(): void
    {
        $tinjauan = new DateTimeImmutable(Coretax::RULES_REVIEWED);

        $this->assertSame(0, Coretax::rulesReviewAgeDays($tinjauan));
        $this->assertSame(30, Coretax::rulesReviewAgeDays($tinjauan->modify('+30 days')));
        $this->assertSame(365, Coretax::rulesReviewAgeDays($tinjauan->modify('+365 days')));
    }

    public function test_umur_tidak_pernah_negatif_bila_jam_komputer_mundur(): void
    {
        $this->assertSame(0, Coretax::rulesReviewAgeDays((new DateTimeImmutable(Coretax::RULES_REVIEWED))->modify('-10 days')));
    }

    public function test_tanpa_argumen_memakai_waktu_sekarang(): void
    {
        $this->assertGreaterThanOrEqual(0, Coretax::rulesReviewAgeDays());
    }
}
