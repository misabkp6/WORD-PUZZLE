<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\GameService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DashboardController extends AbstractController
{
    private GameService $gameService;

    public function __construct(GameService $gameService)
    {
        $this->gameService = $gameService;
    }

    #[Route('/dashboard', name: 'app_dashboard')]
    #[IsGranted('ROLE_STUDENT')]
    public function index(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($user->isAdmin()) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        $allGames = $this->gameService->getUserGames($user);
        $recentGames = array_slice($allGames, 0, 5);

        return $this->render('dashboard/index.html.twig', [
            'user' => $user,
            'recent_games' => $recentGames,
        ]);
    }

    #[Route('/admin', name: 'app_admin')]
    #[IsGranted('ROLE_ADMIN')]
    public function adminDashboard(): Response
    {
        return $this->redirectToRoute('app_admin_dashboard');
    }

    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        $user = $this->getUser();
        return $this->render('home/index.html.twig', [
            'user' => $user,
        ]);
    }
}
