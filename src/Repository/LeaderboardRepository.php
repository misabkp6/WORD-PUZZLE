<?php

namespace App\Repository;

use App\Entity\Leaderboard;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class LeaderboardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Leaderboard::class);
    }

    public function save(Leaderboard $leaderboard, bool $flush = false): void
    {
        $this->getEntityManager()->persist($leaderboard);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Leaderboard $leaderboard, bool $flush = false): void
    {
        $this->getEntityManager()->remove($leaderboard);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function getTopScores(int $limit = 10): array
    {
        return $this->findBy(
            [],
            ['totalScore' => 'DESC', 'createdAt' => 'DESC'],
            $limit
        );
    }

    public function findByUser(User $user): array
    {
        return $this->findBy(
            ['user' => $user],
            ['totalScore' => 'DESC']
        );
    }

    public function getUserBestScore(User $user): ?Leaderboard
    {
        return $this->findOneBy(
            ['user' => $user],
            ['totalScore' => 'DESC']
        );
    }

    public function isScoreInTop10(int $score): bool
    {
        $topScores = $this->getTopScores(10);

        if (count($topScores) < 10) {
            return true;
        }

        $tenthPlace = end($topScores);

        return $score > $tenthPlace->getTotalScore();
    }

    public function getUserRank(User $user): ?int
    {
        $allScores = $this->findBy(
            [],
            ['totalScore' => 'DESC']
        );

        $rank = 1;
        foreach ($allScores as $entry) {
            if ($entry->getUser()->getId() === $user->getId()) {
                return $rank;
            }
            $rank++;
        }

        return null;
    }
}
