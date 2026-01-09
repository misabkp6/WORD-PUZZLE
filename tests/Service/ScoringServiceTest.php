<?php
namespace App\Tests\Service;

use App\Service\ScoringService;
use PHPUnit\Framework\TestCase;

class ScoringServiceTest extends TestCase
{
    private ScoringService $scoring;

    protected function setUp(): void
    {
        $this->scoring = new ScoringService();
    }

    public function testCalculateWordScoreBasic()
    {
        $this->assertSame(3, $this->scoring->calculateWordScore('cat'));
        $this->assertSame(5, $this->scoring->calculateWordScore('HOUSE'));
    }

    public function testCalculateWordScoreHandlesWhitespaceAndCase()
    {
        $this->assertSame(4, $this->scoring->calculateWordScore(' TeSt '));
    }
}
