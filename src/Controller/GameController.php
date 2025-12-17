<?php

// ============================================
// GAME CONTROLLER - Handles all game-related web requests
// ============================================
// This controller manages:
// - Starting new games
// - Playing games (submitting words)
// - Ending games
// - Viewing leaderboard

namespace App\Controller;

use App\Service\GameService;
use App\Service\LeaderboardService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\JsonResponse;

// All routes in this controller start with /game
#[Route('/game')]
#[IsGranted('ROLE_STUDENT')]  // Must be logged in as student
class GameController extends AbstractController
{
    // ============================================
    // CONSTRUCTOR - Inject services
    // ============================================
    public function __construct(
        private GameService $gameService,
        private LeaderboardService $leaderboardService
    ) {
    }

    // ============================================
    // ROUTE: Start New Game
    // ============================================
    // URL: /game/new
    // Creates a new game and redirects to play page
    #[Route('/new', name: 'app_game_new', methods: ['GET'])]
    public function newGame(): Response
    {
        // Get the currently logged-in user
        $user = $this->getUser();

        // Check if user already has an active game
        $activeGame = $this->gameService->getUserActiveGame($user);
        
        if ($activeGame) {
            // Redirect to existing game instead of creating new one
            $this->addFlash('info', 'You already have an active game. Finish it first!');
            return $this->redirectToRoute('app_game_play', ['id' => $activeGame->getId()]);
        }

        // Create a new game
        $game = $this->gameService->startNewGame($user);

        // Show success message
        $this->addFlash('success', 'New game started! Good luck!');

        // Redirect to play page
        return $this->redirectToRoute('app_game_play', ['id' => $game->getId()]);
    }

    // ============================================
    // ROUTE: Play Game
    // ============================================
    // URL: /game/play/{id}
    // Shows the game interface where user submits words
    #[Route('/play/{id}', name: 'app_game_play', methods: ['GET', 'POST'])]
    public function play(int $id, Request $request): Response
    {
        // Get the game from database
        $game = $this->gameService->getGameById($id);

        // Check if game exists
        if (!$game) {
            $this->addFlash('error', 'Game not found');
            return $this->redirectToRoute('app_dashboard');
        }

        // Check if this game belongs to the logged-in user
    /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        if ($game->getUser()->getId() !== $currentUser->getId()) {
            $this->addFlash('error', 'This is not your game!');
            return $this->redirectToRoute('app_dashboard');
        }

        // If game is not playable (no letters left) and not yet finished,
        // finalize it automatically so leaderboard entries are created.
        if (!$game->isPlayable() && $game->getStatus() !== 'finished') {
            $this->gameService->endGame($game);
            // Redirect to results after finalizing
            return $this->redirectToRoute('app_game_results', ['id' => $id]);
        }

        // Handle word submission (POST request)
        if ($request->isMethod('POST')) {
            // Get the word from form
            $word = $request->request->get('word');

            // Submit the word
            $result = $this->gameService->submitWord($game, $word);

            // Show message based on result
            if ($result['success']) {
                $this->addFlash('success', $result['message']);
            } else {
                $this->addFlash('error', $result['message']);
            }

            // Redirect back to same page (prevents form resubmission)
            return $this->redirectToRoute('app_game_play', ['id' => $id]);
        }

        // Get game data for display
        $gameData = $this->gameService->getGameSummary($game);

        // Render the game template
        return $this->render('game/play.html.twig', [
            'game' => $game,
            'gameData' => $gameData,
        ]);
    }

    // ============================================
    // ROUTE: End Game
    // ============================================
    // URL: /game/end/{id}
    // Finishes the game and shows results
    #[Route('/end/{id}', name: 'app_game_end', methods: ['POST'])]
    public function endGame(int $id): Response
    {
        // Get the game from database
        $game = $this->gameService->getGameById($id);

        // Check if game exists
        if (!$game) {
            $this->addFlash('error', 'Game not found');
            return $this->redirectToRoute('app_dashboard');
        }

        // Check if this game belongs to the logged-in user
    /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        if ($game->getUser()->getId() !== $currentUser->getId()) {
            $this->addFlash('error', 'This is not your game!');
            return $this->redirectToRoute('app_dashboard');
        }

        // End the game
        $result = $this->gameService->endGame($game);

        // Show result message
        if ($result['success']) {
            if ($result['added_to_leaderboard']) {
                $this->addFlash('success', "Congratulations! You're #{$result['rank']} on the leaderboard!");
            } else {
                $this->addFlash('info', 'Game finished! Keep practicing to reach the leaderboard!');
            }
        } else {
            $this->addFlash('error', $result['message']);
        }

        // Redirect to results page
        return $this->redirectToRoute('app_game_results', ['id' => $id]);
    }

    // ============================================
    // ROUTE: Game Results
    // ============================================
    // URL: /game/results/{id}
    // Shows final score and statistics
    #[Route('/results/{id}', name: 'app_game_results', methods: ['GET'])]
    public function results(int $id): Response
    {
        // Get the game from database
        $game = $this->gameService->getGameById($id);

        // Check if game exists
        if (!$game) {
            $this->addFlash('error', 'Game not found');
            return $this->redirectToRoute('app_dashboard');
        }

        // Check if this game belongs to the logged-in user
    /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        if ($game->getUser()->getId() !== $currentUser->getId()) {
            $this->addFlash('error', 'This is not your game!');
            return $this->redirectToRoute('app_dashboard');
        }

        // Get game data
        $gameData = $this->gameService->getGameSummary($game);

        // Get user's leaderboard rank (if on board)
        $rank = $this->leaderboardService->getUserRank($currentUser->getId());

        // Render results template
        return $this->render('game/results.html.twig', [
            'game' => $game,
            'gameData' => $gameData,
            'rank' => $rank,
        ]);
    }

    // ============================================
    // ROUTE: Leaderboard
    // ============================================
    // URL: /game/leaderboard
    // Shows top 10 high scores
    #[Route('/leaderboard', name: 'app_leaderboard', methods: ['GET'])]
    public function leaderboard(): Response
    {
        // Get top 10 scores
        $leaderboardData = $this->leaderboardService->getLeaderboardData();

        // Get current user's rank (if on board)
    /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        $userRank = $this->leaderboardService->getUserRank($currentUser->getId());

        // Render leaderboard template
        return $this->render('game/leaderboard.html.twig', [
            'leaderboard' => $leaderboardData,
            'userRank' => $userRank,
        ]);
    }

    // ===== DEBUG: Validate a word for a game (helpful during testing)
    // Example: /game/debug-validate?game=1&word=CAT
    #[Route('/debug-validate', name: 'app_game_debug_validate', methods: ['GET'])]
    public function debugValidate(Request $request): JsonResponse
    {
        $gameId = (int) $request->query->get('game');
        $word = strtoupper(trim((string) $request->query->get('word', '')));

        if (!$gameId || $word === '') {
            return new JsonResponse(['error' => 'Provide game and word query parameters, e.g. ?game=1&word=cat'], 400);
        }

        $game = $this->gameService->getGameById($gameId);
        if (!$game) {
            return new JsonResponse(['error' => 'Game not found'], 404);
        }

        $result = $this->gameService->debugValidateWord($game, $word);

        return new JsonResponse(
            array_merge(['game_id' => $gameId, 'word' => $word], $result)
        );
    }

    // ROUTE: Game History
    // URL: /game/history
    // Shows all games played by the user
    #[Route('/history', name: 'app_game_history', methods: ['GET'])]
    public function history(): Response
    {
        // Get the currently logged-in user
        $user = $this->getUser();

        // Get all user's games
        $games = $this->gameService->getUserGames($user);

        // Render history template
        return $this->render('game/history.html.twig', [
            'games' => $games,
        ]);
    }
}
