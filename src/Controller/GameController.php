<?php

namespace App\Controller;

use App\Service\GameService;
use App\Service\LeaderboardService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\JsonResponse;

#[Route('/game')]
#[IsGranted('ROLE_STUDENT')]
class GameController extends AbstractController
{
    private RequestStack $requestStack;

    public function __construct(
        private GameService $gameService,
        private LeaderboardService $leaderboardService,
        RequestStack $requestStack
    ) {
        $this->requestStack = $requestStack;
    }

    #[Route('/new', name: 'app_game_new', methods: ['GET'])]
    public function newGame(): Response
    {
        $user = $this->getUser();
        $activeGame = $this->gameService->getUserActiveGame($user);

        if ($activeGame) {
            $this->addFlash('info', 'You already have an active game. Finish it first!');
            return $this->redirectToRoute('app_game_play', ['id' => $activeGame->getId()]);
        }

        $game = $this->gameService->startNewGame($user);
        // Clear any leftover flash messages from previous page so old messages
        // don't appear on a freshly started game.
        $session = $this->requestStack->getSession();
        if ($session instanceof \Symfony\Component\HttpFoundation\Session\Session) {
            $session->getFlashBag()->clear();
        }

        $this->addFlash('success', 'New game started! Good luck!');
        return $this->redirectToRoute('app_game_play', ['id' => $game->getId()]);
    }

    #[Route('/play/{id}', name: 'app_game_play', methods: ['GET', 'POST'])]
    public function play(int $id, Request $request): Response
    {
        $game = $this->gameService->getGameById($id);
        if (!$game) {
            $this->addFlash('error', 'Game not found');
            return $this->redirectToRoute('app_dashboard');
        }

        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        if ($game->getUser()->getId() !== $currentUser->getId()) {
            $this->addFlash('error', 'This is not your game!');
            return $this->redirectToRoute('app_dashboard');
        }

        if (!$game->isPlayable() && $game->getStatus() !== 'finished') {
            $this->gameService->endGame($game);
            return $this->redirectToRoute('app_game_results', ['id' => $id]);
        }

        if ($request->isMethod('POST')) {
            $word = $request->request->get('word');
            $result = $this->gameService->submitWord($game, $word);
            if ($result['success']) {
                $this->addFlash('success', $result['message']);
            } else {
                $this->addFlash('error', $result['message']);
            }
            return $this->redirectToRoute('app_game_play', ['id' => $id]);
        }

        $gameData = $this->gameService->getGameSummary($game);
        return $this->render('game/play.html.twig', [
            'game' => $game,
            'gameData' => $gameData,
        ]);
    }

    #[Route('/end/{id}', name: 'app_game_end', methods: ['POST'])]
    public function endGame(int $id): Response
    {
        $game = $this->gameService->getGameById($id);
        if (!$game) {
            $this->addFlash('error', 'Game not found');
            return $this->redirectToRoute('app_dashboard');
        }

        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        if ($game->getUser()->getId() !== $currentUser->getId()) {
            $this->addFlash('error', 'This is not your game!');
            return $this->redirectToRoute('app_dashboard');
        }

        $result = $this->gameService->endGame($game);
        if ($result['success']) {
            if ($result['added_to_leaderboard']) {
                $this->addFlash('success', "Congratulations! You're #{$result['rank']} on the leaderboard!");
            } else {
                $this->addFlash('info', 'Game finished! Keep practicing to reach the leaderboard!');
            }
        } else {
            $this->addFlash('error', $result['message']);
        }

        return $this->redirectToRoute('app_game_results', ['id' => $id]);
    }

    #[Route('/results/{id}', name: 'app_game_results', methods: ['GET'])]
    public function results(int $id): Response
    {
        $game = $this->gameService->getGameById($id);
        if (!$game) {
            $this->addFlash('error', 'Game not found');
            return $this->redirectToRoute('app_dashboard');
        }

        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        if ($game->getUser()->getId() !== $currentUser->getId()) {
            $this->addFlash('error', 'This is not your game!');
            return $this->redirectToRoute('app_dashboard');
        }

        $gameData = $this->gameService->getGameSummary($game);
        $rank = $this->leaderboardService->getUserRank($currentUser->getId());

        return $this->render('game/results.html.twig', [
            'game' => $game,
            'gameData' => $gameData,
            'rank' => $rank,
        ]);
    }

    #[Route('/leaderboard', name: 'app_leaderboard', methods: ['GET'])]
    public function leaderboard(): Response
    {
        $leaderboardData = $this->leaderboardService->getLeaderboardData();
        /** @var \App\Entity\User $currentUser */
        $currentUser = $this->getUser();
        $userRank = $this->leaderboardService->getUserRank($currentUser->getId());

        return $this->render('game/leaderboard.html.twig', [
            'leaderboard' => $leaderboardData,
            'userRank' => $userRank,
        ]);
    }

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

    #[Route('/history', name: 'app_game_history', methods: ['GET'])]
    public function history(): Response
    {
        $user = $this->getUser();
        $games = $this->gameService->getUserGames($user);
        return $this->render('game/history.html.twig', [
            'games' => $games,
        ]);
    }
}
