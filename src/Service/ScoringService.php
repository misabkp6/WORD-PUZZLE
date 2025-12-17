<?php

// ============================================
// SCORING SERVICE
// ============================================
// This service calculates points
// Simple rule: Each letter = 1 point

namespace App\Service;

use App\Entity\Game;
use App\Entity\Submission;

class ScoringService
{
    // ============================================
    // PUBLIC METHODS
    // ============================================

    // Calculate score for a word
    // Rule: Each letter = 1 point
    // Example: "CAT" = 3 points, "HOUSE" = 5 points
    public function calculateWordScore(string $word): int
    {
        // Remove spaces and convert to uppercase
        $word = strtoupper(trim($word));

        // Count letters (each letter = 1 point)
        return strlen($word);
    }

    // Calculate total score for a game
    // Adds up all submission points
    public function calculateGameScore(Game $game): int
    {
        $totalScore = 0;

        // Loop through all submissions in the game
        foreach ($game->getSubmissions() as $submission) {
            // Add each submission's points to total
            $totalScore += $submission->getPoints();
        }

        return $totalScore;
    }

    // Calculate average score for multiple games
    // Returns the average (mean) score
    public function calculateAverageScore(array $games): float
    {
        // If no games, return 0
        if (empty($games)) {
            return 0.0;
        }

        $totalScore = 0;

        // Add up all game scores
        foreach ($games as $game) {
            $totalScore += $game->getScore();
        }

        // Calculate average
        $average = $totalScore / count($games);

        // Round to 2 decimal places
        return round($average, 2);
    }

    // Get statistics for a game
    // Returns useful information about the game
    public function getGameStats(Game $game): array
    {
        $submissions = $game->getSubmissions();
        $words = [];
        $totalLetters = 0;

        // Collect words and count letters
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

    // Check if a score is a "high score"
    // High score = better than 50% of games
    public function isHighScore(int $score, array $allScores): bool
    {
        // If no other scores, any score is high
        if (empty($allScores)) {
            return true;
        }

        // Sort scores
        sort($allScores);

        // Get median (middle value)
        $count = count($allScores);
        $middle = floor($count / 2);
        $median = $allScores[$middle];

        // High score if above median
        return $score > $median;
    }

    // Calculate points breakdown
    // Shows how points were earned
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
