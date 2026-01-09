<?php

namespace App\Tests\Service;

use App\Service\LeaderboardService;
use App\Repository\LeaderboardRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class LeaderboardServiceTest extends TestCase
{
    public function testGetScoreRankAndUserRankAndData(): void
    {
        $user1 = $this->createMock(\App\Entity\User::class);
        $user1->method('getId')->willReturn(1);
        $user1->method('getName')->willReturn('Alice');

        $user2 = $this->createMock(\App\Entity\User::class);
        $user2->method('getId')->willReturn(2);
        $user2->method('getName')->willReturn('Bob');

        $entry1 = $this->createMock(\App\Entity\Leaderboard::class);
        $entry1->method('getUser')->willReturn($user1);
        $entry1->method('getTotalScore')->willReturn(100);
        $entry1->method('getWords')->willReturn(['WORD']);
        $entry1->method('getWordCount')->willReturn(1);
        $entry1->method('getCreatedAt')->willReturn(new \DateTimeImmutable('2025-01-01 10:00'));

        $entry2 = $this->createMock(\App\Entity\Leaderboard::class);
        $entry2->method('getUser')->willReturn($user2);
        $entry2->method('getTotalScore')->willReturn(80);
        $entry2->method('getWords')->willReturn(['ABC']);
        $entry2->method('getWordCount')->willReturn(1);
        $entry2->method('getCreatedAt')->willReturn(new \DateTimeImmutable('2025-01-02 11:00'));

        $repo = $this->createMock(LeaderboardRepository::class);
        $repo->method('getTopScores')->with(10)->willReturn([$entry1, $entry2]);

        $em = $this->createMock(EntityManagerInterface::class);

        $service = new LeaderboardService($repo, $em);

        // Score ranking
        $this->assertEquals(2, $service->getScoreRank(90));
        $this->assertEquals(1, $service->getScoreRank(150));
        $this->assertEquals(3, $service->getScoreRank(70));

        // User rank and presence
        $this->assertEquals(1, $service->getUserRank(1));
        $this->assertEquals(2, $service->getUserRank(2));
        $this->assertTrue($service->isUserOnLeaderboard(1));
        $this->assertFalse($service->isUserOnLeaderboard(999));

        // Best score
        $this->assertEquals(100, $service->getUserBestScore(1));
        $this->assertEquals(0, $service->getUserBestScore(999));

        // Leaderboard data format
        $data = $service->getLeaderboardData();
        $this->assertCount(2, $data);
        $this->assertEquals('Alice', $data[0]['user_name']);
        $this->assertEquals(1, $data[0]['rank']);
        $this->assertEquals(100, $data[0]['score']);
        $this->assertEquals(['WORD'], $data[0]['words']);
        $this->assertEquals(1, $data[0]['word_count']);
        $this->assertEquals('2025-01-01 10:00', $data[0]['date']);
    }
}
