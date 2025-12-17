<?php

// ============================================
// LEADERBOARD REPOSITORY - Helper for Leaderboard database queries
// ============================================
// This class helps us find, save, and delete Leaderboard records
// Think of it as a "High Score Database Manager"

namespace App\Repository;

use App\Entity\Leaderboard;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

// This repository manages Leaderboard entities
class LeaderboardRepository extends ServiceEntityRepository
{
    // Constructor - Symfony calls this automatically
    public function __construct(ManagerRegistry $registry)
    {
        // Tell parent we're managing Leaderboard entities
        parent::__construct($registry, Leaderboard::class);
    }

    // ============================================
    // SAVE & DELETE METHODS
    // ============================================

    // Save a leaderboard entry to the database
    public function save(Leaderboard $leaderboard, bool $flush = false): void
    {
        // Prepare the leaderboard entry for saving
        $this->getEntityManager()->persist($leaderboard);

        // If flush is true, save to database now
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    // Delete a leaderboard entry from database
    public function remove(Leaderboard $leaderboard, bool $flush = false): void
    {
        // Mark leaderboard entry for deletion
        $this->getEntityManager()->remove($leaderboard);

        // If flush is true, delete from database now
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    // ============================================
    // FIND METHODS (Query the database)
    // ============================================

    // Get the TOP scores (default: top 10)
    // Returns array of Leaderboard objects
    // Ordered by highest score first
    public function getTopScores(int $limit = 10): array
    {
        // Find entries ordered by:
        // 1. Highest total score first
        // 2. If tied, newest first
        return $this->findBy(
            [],
            ['totalScore' => 'DESC', 'createdAt' => 'DESC'],
            $limit  // Only get top X entries
        );
    }

    // Find all leaderboard entries for a specific user
    public function findByUser(User $user): array
    {
        return $this->findBy(
            ['user' => $user],
            ['totalScore' => 'DESC']
        );
    }

    // Get user's best score
    public function getUserBestScore(User $user): ?Leaderboard
    {
        // Find ONE entry for this user
        // Ordered by highest score
        return $this->findOneBy(
            ['user' => $user],
            ['totalScore' => 'DESC']
        );
    }

    // Check if a score qualifies for top 10
    // Returns true if score is good enough
    public function isScoreInTop10(int $score): bool
    {
        // Get current top 10
        $topScores = $this->getTopScores(10);

        // If less than 10 entries, any score qualifies
        if (count($topScores) < 10) {
            return true;
        }

        // Get the 10th place score (lowest in top 10)
        $tenthPlace = end($topScores);

        // Check if new score is higher than 10th place
        return $score > $tenthPlace->getTotalScore();
    }

    // Get user's rank (position on leaderboard)
    // Returns position number (1 = first place)
    public function getUserRank(User $user): ?int
    {
        // Get ALL leaderboard entries ordered by score
        $allScores = $this->findBy(
            [],
            ['totalScore' => 'DESC']
        );

        // Loop through and find user's position
        $rank = 1;
        foreach ($allScores as $entry) {
            if ($entry->getUser()->getId() === $user->getId()) {
                return $rank;
            }
            $rank++;
        }

        // User not found in leaderboard
        return null;
    }
}
