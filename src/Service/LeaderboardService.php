<?php

// ============================================
// LEADERBOARD SERVICE
// ============================================
// This service manages the top 10 leaderboard
// Adds scores, checks rankings, etc.

namespace App\Service;

use App\Entity\Game;
use App\Entity\Leaderboard;
use App\Repository\LeaderboardRepository;
use Doctrine\ORM\EntityManagerInterface;

class LeaderboardService
{
    // ============================================
    // CONSTRUCTOR - Inject dependencies
    // ============================================
    public function __construct(
        private LeaderboardRepository $leaderboardRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    // ============================================
    // PUBLIC METHODS
    // ============================================

    // Add a game to leaderboard (if score is high enough)
    // Returns true if added, false if not
    public function addToLeaderboard(Game $game): bool
    {
        // Only add finished games
        if ($game->getStatus() !== 'finished') {
            return false;
        }

        // Get game score
        $score = $game->getScore();

        // Check if score qualifies for top 10
        if (!$this->leaderboardRepository->isScoreInTop10($score)) {
            return false;
        }

        // Collect all words from submissions
        $words = [];
        foreach ($game->getSubmissions() as $submission) {
            $words[] = $submission->getWord();
        }

        // Create new leaderboard entry
        $leaderboardEntry = new Leaderboard();
        $leaderboardEntry->setUser($game->getUser());
        $leaderboardEntry->setGame($game);
        $leaderboardEntry->setWords($words);
        $leaderboardEntry->setTotalScore($score);

        // Save to database
        $this->entityManager->persist($leaderboardEntry);
        $this->entityManager->flush();

        // Clean up - keep only top 10
        $this->maintainTop10();

        return true;
    }

    // Get top 10 scores
    // Returns array of Leaderboard objects
    public function getTop10(): array
    {
        return $this->leaderboardRepository->getTopScores(10);
    }

    // Get user's rank on leaderboard
    // Returns position number or null if not on board
    public function getUserRank(int $userId): ?int
    {
        $top10 = $this->getTop10();

        // Find user in top 10
        $rank = 1;
        foreach ($top10 as $entry) {
            if ($entry->getUser()->getId() === $userId) {
                return $rank;
            }
            $rank++;
        }

        // User not in top 10
        return null;
    }

    // Check if user is on leaderboard
    // Returns true if in top 10
    public function isUserOnLeaderboard(int $userId): bool
    {
        return $this->getUserRank($userId) !== null;
    }

    // Get leaderboard data formatted for display
    // Returns array ready for templates
    public function getLeaderboardData(): array
    {
        $top10 = $this->getTop10();
        $data = [];

        $rank = 1;
        foreach ($top10 as $entry) {
            $data[] = [
                'rank' => $rank,
                'user_name' => $entry->getUser()->getName(),
                'score' => $entry->getTotalScore(),
                'words' => $entry->getWords(),
                'word_count' => $entry->getWordCount(),
                'date' => $entry->getCreatedAt()->format('Y-m-d H:i'),
            ];
            $rank++;
        }

        return $data;
    }

    // Get user's best score on leaderboard
    // Returns score or 0 if not on board
    public function getUserBestScore(int $userId): int
    {
        $top10 = $this->getTop10();

        foreach ($top10 as $entry) {
            if ($entry->getUser()->getId() === $userId) {
                return $entry->getTotalScore();
            }
        }

        return 0;
    }

    // ============================================
    // PRIVATE HELPER METHODS
    // ============================================

    // Keep only top 10 entries, delete the rest
    private function maintainTop10(): void
    {
        // Get ALL leaderboard entries ordered by score
        $allEntries = $this->leaderboardRepository->findBy(
            [],
            ['totalScore' => 'DESC', 'createdAt' => 'DESC']
        );

        // If more than 10 entries, delete extras
        if (count($allEntries) > 10) {
            // Get entries after position 10
            $entriesToDelete = array_slice($allEntries, 10);

            // Delete each extra entry
            foreach ($entriesToDelete as $entry) {
                $this->entityManager->remove($entry);
            }

            // Save changes
            $this->entityManager->flush();
        }
    }

    // Check what rank a score would get
    // Returns position (1-10) or null if not in top 10
    public function getScoreRank(int $score): ?int
    {
        $top10 = $this->getTop10();

        // Compare with each entry
        $rank = 1;
        foreach ($top10 as $entry) {
            if ($score > $entry->getTotalScore()) {
                return $rank;
            }
            $rank++;
        }

        // If we got here and there's less than 10 entries, it makes the list
        if (count($top10) < 10) {
            return $rank;
        }

        // Score doesn't make top 10
        return null;
    }

    // Update or create leaderboard entry for a given game
    // This centralizes the logic so any place that changes a game's score
    // can call this to keep leaderboard in sync.
    public function updateLeaderboardForGame(Game $game): void
    {
        $score = (int) $game->getScore();

        // Find existing leaderboard entry for this game
        $existing = $this->leaderboardRepository->findOneBy(['game' => $game]);

        if ($existing) {
            // Update existing entry
            $existing->setTotalScore($score);
            $this->entityManager->flush();
        } else {
            // If the game qualifies for top 10, create a new entry
            if ($this->leaderboardRepository->isScoreInTop10($score)) {
                $entry = new Leaderboard();
                $entry->setUser($game->getUser());
                $entry->setGame($game);

                $words = [];
                foreach ($game->getSubmissions() as $submission) {
                    $words[] = $submission->getWord();
                }
                $entry->setWords($words);
                $entry->setTotalScore($score);

                $this->entityManager->persist($entry);
                $this->entityManager->flush();
            }
        }

        // Ensure leaderboard size is trimmed to top 10
        $this->maintainTop10();
    }
}
