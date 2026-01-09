<?php
namespace App\Tests\Service;

use App\Entity\Game;
use App\Entity\Submission;
use App\Service\ScoringService;
use PHPUnit\Framework\TestCase;

class ScoringServiceGameScoreTest extends TestCase
{
    private ScoringService $scoring;

    protected function setUp(): void
    {
        $this->scoring = new ScoringService();
    }

    public function testCalculateGameScoreSumsSubmissionPoints()
    {
        $game = new Game();

        $s1 = new Submission();
        $s1->setPoints(3);

        $s2 = new Submission();
        $s2->setPoints(4);

        // Add submissions to game
        $game->addSubmission($s1);
        $game->addSubmission($s2);

        $this->assertSame(7, $this->scoring->calculateGameScore($game));
    }
}
