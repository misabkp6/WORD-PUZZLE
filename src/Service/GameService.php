<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\Submission;
use App\Entity\User;
use App\Repository\GameRepository;
use App\Repository\SubmissionRepository;
use Doctrine\ORM\EntityManagerInterface;

class GameService
{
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

    public function startNewGame(User $user): Game
    {
        $envLength = getenv('WORD_PUZZLE_LENGTH');
        $length = 9;
        if ($envLength !== false && is_numeric($envLength) && (int)$envLength > 0) {
            $length = (int)$envLength;
        }

        $puzzleLetters = $this->puzzleGenerator->generatePuzzleWithLength($length);

        $game = new Game();
        $game->setUser($user);
        $game->setPuzzleLetters($puzzleLetters);
        $game->setUsedLetters('');
        $game->setScore(0);
        $game->setStatus('playing');

        $this->entityManager->persist($game);
        $this->entityManager->flush();

        return $game;
    }

    public function submitWord(Game $game, string $word): array
    {
        if (!$game->isPlayable()) {
            return [
                'success' => false,
                'message' => 'Game is already finished'
            ];
        }

        $word = strtoupper(trim($word));

        $alreadySubmitted = $this->submissionRepository->isWordAlreadySubmitted($game, $word);
        if ($alreadySubmitted) {
            return [
                'success' => false,
                'message' => 'You already submitted this word'
            ];
        }

        $availableLetters = $game->getAvailableLetters();

        $validation = $this->wordValidator->validateWord($word, $availableLetters);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'message' => $validation['message']
            ];
        }

        $points = $this->scoringService->calculateWordScore($word);

        $submission = new Submission();
        $submission->setGame($game);
        $submission->setWord($word);
        $submission->setPoints($points);

        $newUsedLetters = $game->getUsedLetters() . $word;
        $game->setUsedLetters($newUsedLetters);
        $game->setScore($game->getScore() + $points);
        $game->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($submission);
        $this->entityManager->persist($game);
        $this->entityManager->flush();

        return [
            'success' => true,
            'message' => "Great! '{$word}' is worth {$points} points!",
            'points' => $points,
            'total_score' => $game->getScore(),
            'available_letters' => $game->getAvailableLetters()
        ];
    }

    public function endGame(Game $game): array
    {
        if ($game->getStatus() === 'finished') {
            return [
                'success' => false,
                'message' => 'Game is already finished'
            ];
        }

        $game->setStatus('finished');
        $game->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($game);
        $this->entityManager->flush();

        $stats = $this->scoringService->getGameStats($game);

        $addedToLeaderboard = $this->leaderboardService->addToLeaderboard($game);

        $rank = null;
        if ($addedToLeaderboard) {
            $rank = $this->leaderboardService->getUserRank($game->getUser()->getId());
        }

        return [
            'success' => true,
            'message' => 'Game finished!',
            'stats' => $stats,
            'added_to_leaderboard' => $addedToLeaderboard,
            'rank' => $rank,
        ];
    }

    public function getUserActiveGame(User $user): ?Game
    {
        return $this->gameRepository->findActiveGameByUser($user);
    }

    public function getUserGames(User $user): array
    {
        return $this->gameRepository->findByUser($user);
    }

    public function getGameById(int $id): ?Game
    {
        return $this->gameRepository->find($id);
    }

    public function canUserStartNewGame(User $user): bool
    {
        $activeGame = $this->getUserActiveGame($user);
        return $activeGame === null;
    }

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
