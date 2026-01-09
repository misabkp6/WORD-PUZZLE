<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\Submission;

class ScoringService
{
    public function calculateWordScore(string $word): int
    {
        $word = strtoupper(trim($word));
        return strlen($word);
    }

    public function calculateGameScore(Game $game): int
    {
        $totalScore = 0;

        foreach ($game->getSubmissions() as $submission) {
            $totalScore += $submission->getPoints();
        }
        return $totalScore;
    }

    public function calculateAverageScore(array $games): float
    {
        if (empty($games)) {
            return 0.0;
        }
        $totalScore = 0;
        foreach ($games as $game) {
            $totalScore += $game->getScore();
        }
        return round($totalScore / count($games), 2);
    }

    public function getGameStats(Game $game): array
    {
        $submissions = $game->getSubmissions();
        $words = [];
        $totalLetters = 0;

        foreach ($submissions as $submission) {
            $words[] = $submission->getWord();
            $totalLetters += strlen($submission->getWord());
        }
        return [
            'total_score' => $game->getScore(),
            'word_count' => count($submissions),
            'words' => $words,
            'total_letters_used' => $totalLetters,
            'average_word_length' => count($submissions) > 0
                ? round($totalLetters / count($submissions), 1)
                : 0,
            'letters_remaining' => strlen($game->getAvailableLetters()),
        ];
    }

    public function isHighScore(int $score, array $allScores): bool
    {
        if (empty($allScores)) {
            return true;
        }
        sort($allScores);
        $count = count($allScores);
        $middle = floor($count / 2);
        $median = $allScores[$middle];
        return $score > $median;
    }

    public function getPointsBreakdown(Game $game): array
    {
        $breakdown = [];

        foreach ($game->getSubmissions() as $submission) {
            $breakdown[] = [
                'word' => $submission->getWord(),
                'points' => $submission->getPoints(),
                'submitted_at' => $submission->getSubmittedAt()->format('H:i:s'),
            ];
        }
        return $breakdown;
    }
}
