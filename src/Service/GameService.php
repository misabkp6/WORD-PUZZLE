<?php

// ============================================
// GAME SERVICE - Orchestrates the entire game flow
// ============================================
// This is the "master controller" that uses all other services
// It manages: starting games, submitting words, ending games

namespace App\Service;

use App\Entity\Game;
use App\Entity\Submission;
use App\Entity\User;
use App\Repository\GameRepository;
use App\Repository\SubmissionRepository;
use Doctrine\ORM\EntityManagerInterface;

class GameService
{
    // ============================================
    // CONSTRUCTOR - Inject all dependencies
    // ============================================
    public function __construct(
        private PuzzleGeneratorService $puzzleGenerator,
        private WordValidatorService $wordValidator,
        private ScoringService $scoringService,
        private LeaderboardService $leaderboardService,
        private GameRepository $gameRepository,
        private SubmissionRepository $submissionRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    // ============================================
    // GAME FLOW METHODS
    // ============================================

    // Start a new game for a user
    // Creates game with random puzzle letters
    public function startNewGame(User $user): Game
    {
        // Determine desired puzzle length (env var WORD_PUZZLE_LENGTH or default 9)
        $envLength = getenv('WORD_PUZZLE_LENGTH');
        $length = 9;
        if ($envLength !== false && is_numeric($envLength) && (int)$envLength > 0) {
            $length = (int)$envLength;
        }

        // Generate random puzzle letters with desired length
        $puzzleLetters = $this->puzzleGenerator->generatePuzzleWithLength($length);

        // Create new game entity
        $game = new Game();
        $game->setUser($user);
        $game->setPuzzleLetters($puzzleLetters);
        $game->setUsedLetters('');  // No letters used yet
        $game->setScore(0);         // Start with 0 points
        $game->setStatus('playing'); // Game is active

        // Save to database
        $this->entityManager->persist($game);
        $this->entityManager->flush();

        return $game;
    }

    // Submit a word in a game
    // Returns array with result: success/error and message
    public function submitWord(Game $game, string $word): array
    {
        // Step 1: Check if game is still playable
        if (!$game->isPlayable()) {
            return [
                'success' => false,
                'message' => 'Game is already finished'
            ];
        }

        // Step 2: Clean up the word (trim spaces, uppercase)
        $word = strtoupper(trim($word));

        // Step 3: Check if word was already submitted
        $alreadySubmitted = $this->submissionRepository->isWordAlreadySubmitted($game, $word);
        if ($alreadySubmitted) {
            return [
                'success' => false,
                'message' => 'You already submitted this word'
            ];
        }

        // Step 4: Get available letters
        $availableLetters = $game->getAvailableLetters();

        // Step 5: Validate the word
        $validation = $this->wordValidator->validateWord($word, $availableLetters);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'message' => $validation['message']
            ];
        }

        // Step 6: Calculate points for this word
        $points = $this->scoringService->calculateWordScore($word);

        // Step 7: Create submission record
        $submission = new Submission();
        $submission->setGame($game);
        $submission->setWord($word);
        $submission->setPoints($points);

        // Step 8: Update game - add used letters and score
        $newUsedLetters = $game->getUsedLetters() . $word;
        $game->setUsedLetters($newUsedLetters);
        $game->setScore($game->getScore() + $points);
        $game->setUpdatedAt(new \DateTimeImmutable());

        // Step 9: Save everything to database
        $this->entityManager->persist($submission);
        $this->entityManager->persist($game);
        $this->entityManager->flush();

        // Step 10: Return success
        return [
            'success' => true,
            'message' => "Great! '{$word}' is worth {$points} points!",
            'points' => $points,
            'total_score' => $game->getScore(),
            'available_letters' => $game->getAvailableLetters()
        ];
    }

    // End a game
    // Changes status to 'finished' and adds to leaderboard if qualified
    public function endGame(Game $game): array
    {
        // Step 1: Check if game is already finished
        if ($game->getStatus() === 'finished') {
            return [
                'success' => false,
                'message' => 'Game is already finished'
            ];
        }

        // Step 2: Mark game as finished
        $game->setStatus('finished');
        $game->setUpdatedAt(new \DateTimeImmutable());

        // Optional bonus: award extra points if the player cleared all letters
        //$lettersRemaining = strlen($game->getAvailableLetters());
        //$allClearBonus = 0;
        //if ($lettersRemaining === 0) {
            // Award a small bonus for clearing the puzzle (configurable later)
            //$allClearBonus = 10;
           // $game->setScore($game->getScore() + $allClearBonus);
        //}

        // Step 3: Save to database (with any bonus applied)
        $this->entityManager->persist($game);
        $this->entityManager->flush();

        // Step 4: Get game statistics
        $stats = $this->scoringService->getGameStats($game);

        // Step 5: Try to add to leaderboard
        $addedToLeaderboard = $this->leaderboardService->addToLeaderboard($game);

        // Step 6: Get user's rank if on leaderboard
        $rank = null;
        if ($addedToLeaderboard) {
            $rank = $this->leaderboardService->getUserRank($game->getUser()->getId());
        }

        // Step 7: Return result including any bonus
        return [
            'success' => true,
            'message' => 'Game finished!',
            'stats' => $stats,
            'added_to_leaderboard' => $addedToLeaderboard,
            'rank' => $rank,
            //'all_clear_bonus' => $allClearBonus,
        ];
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    // Get user's active game (if any)
    // Returns Game or null
    public function getUserActiveGame(User $user): ?Game
    {
        return $this->gameRepository->findActiveGameByUser($user);
    }

    // Get all games for a user
    public function getUserGames(User $user): array
    {
        return $this->gameRepository->findByUser($user);
    }

    // Get game by ID
    public function getGameById(int $id): ?Game
    {
        return $this->gameRepository->find($id);
    }

    // Check if user can start a new game
    // Returns true if no active game exists
    public function canUserStartNewGame(User $user): bool
    {
        $activeGame = $this->getUserActiveGame($user);
        return $activeGame === null;
    }

    // Get game summary for display
    // Returns formatted data for templates
    public function getGameSummary(Game $game): array
    {
        $submissions = $game->getSubmissions();
        $words = [];

        foreach ($submissions as $submission) {
            $words[] = [
                'word' => $submission->getWord(),
                'points' => $submission->getPoints(),
                'time' => $submission->getSubmittedAt()->format('H:i:s')
            ];
        }

        return [
            'id' => $game->getId(),
            'puzzle_letters' => $game->getPuzzleLetters(),
            'available_letters' => $game->getAvailableLetters(),
            'used_letters' => $game->getUsedLetters(),
            'score' => $game->getScore(),
            'status' => $game->getStatus(),
            'words' => $words,
            'word_count' => count($submissions),
            'is_playable' => $game->isPlayable(),
            'created_at' => $game->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }

    // Debug helper: validate a word for a specific game
    // Returns array with can_form and is_in_dictionary
    public function debugValidateWord(Game $game, string $word): array
    {
        $word = strtoupper(trim($word));
        $available = $game->getAvailableLetters();

        return [
            'can_form' => $this->wordValidator->canFormWord($word, $available),
            'is_in_dictionary' => $this->wordValidator->isValidEnglishWord($word),
            'available_letters' => $available,
        ];
    }
}
