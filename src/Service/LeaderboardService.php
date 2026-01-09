<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\Leaderboard;
use App\Repository\LeaderboardRepository;
use Doctrine\ORM\EntityManagerInterface;

class LeaderboardService
{
    public function __construct(
        private LeaderboardRepository $leaderboardRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function addToLeaderboard(Game $game): bool
    {
        if ($game->getStatus() !== 'finished') {
            return false;
        }

        $score = $game->getScore();

        if (!$this->leaderboardRepository->isScoreInTop10($score)) {
            return false;
        }

        $words = [];
        foreach ($game->getSubmissions() as $submission) {
            $words[] = $submission->getWord();
        }

        $leaderboardEntry = new Leaderboard();
        $leaderboardEntry->setUser($game->getUser());
        $leaderboardEntry->setGame($game);
        $leaderboardEntry->setWords($words);
        $leaderboardEntry->setTotalScore($score);

        $this->entityManager->persist($leaderboardEntry);
        $this->entityManager->flush();

        $this->maintainTop10();

        return true;
    }

    public function getTop10(): array
    {
        return $this->leaderboardRepository->getTopScores(10);
    }

    public function getUserRank(int $userId): ?int
    {
        $top10 = $this->getTop10();

        $rank = 1;
        foreach ($top10 as $entry) {
            if ($entry->getUser()->getId() === $userId) {
                return $rank;
            }
            $rank++;
        }

        return null;
    }

    public function isUserOnLeaderboard(int $userId): bool
    {
        return $this->getUserRank($userId) !== null;
    }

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

    private function maintainTop10(): void
    {
        $allEntries = $this->leaderboardRepository->findBy(
            [],
            ['totalScore' => 'DESC', 'createdAt' => 'DESC']
        );

        if (count($allEntries) > 10) {
            $entriesToDelete = array_slice($allEntries, 10);

            foreach ($entriesToDelete as $entry) {
                $this->entityManager->remove($entry);
            }

            $this->entityManager->flush();
        }
    }

    public function getScoreRank(int $score): ?int
    {
        $top10 = $this->getTop10();

        $rank = 1;
        foreach ($top10 as $entry) {
            if ($score > $entry->getTotalScore()) {
                return $rank;
            }
            $rank++;
        }

        if (count($top10) < 10) {
            return $rank;
        }

        return null;
    }

    public function updateLeaderboardForGame(Game $game): void
    {
        $score = (int) $game->getScore();

        $existing = $this->leaderboardRepository->findOneBy(['game' => $game]);

        if ($existing) {
            $existing->setTotalScore($score);
            $this->entityManager->flush();
        } else {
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

        $this->maintainTop10();
    }
}
