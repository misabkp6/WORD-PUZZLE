<?php

// This file defines the DashboardController
// Dashboard = the main page users see after logging in

namespace App\Controller;

use App\Entity\User;
use App\Service\GameService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DashboardController extends AbstractController
{
    // Constructor - inject GameService to get user games
    private GameService $gameService;

    public function __construct(GameService $gameService)
    {
        $this->gameService = $gameService;
    }

    // ===== STUDENT DASHBOARD =====
    // URL: http://localhost:8000/dashboard
    // Requires: User must be logged in with STUDENT role
    #[Route('/dashboard', name: 'app_dashboard')]
    #[IsGranted('ROLE_STUDENT')]
    public function index(): Response
    {
        // Get the currently logged-in user
        /** @var User $user */
        $user = $this->getUser();

        // If user is admin, redirect to admin dashboard
        if ($user->isAdmin()) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        // Get user's recent games (last 5)
        $allGames = $this->gameService->getUserGames($user);
        $recentGames = array_slice($allGames, 0, 5);

        // Render dashboard template and pass user data
        return $this->render('dashboard/index.html.twig', [
            'user' => $user,
            'recent_games' => $recentGames,
        ]);
    }

    // ===== OLD ADMIN ROUTE - Redirects to new admin panel =====
    // URL: http://localhost:8000/admin
    // This is kept for backward compatibility
    #[Route('/admin', name: 'app_admin')]
    #[IsGranted('ROLE_ADMIN')]
    public function adminDashboard(): Response
    {
        // Redirect to new admin dashboard
        return $this->redirectToRoute('app_admin_dashboard');
    }

    // ===== HOME PAGE =====
    // URL: http://localhost:8000/
    // Accessible to everyone (logged in or not)
    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        // Always render welcome page. If user is logged in we still show
        // the welcome screen but provide a "Go to Dashboard" button there.
        // This avoids automatically redirecting users to the login form
        // when the app starts.
        $user = $this->getUser();
        return $this->render('home/index.html.twig', [
            'user' => $user,
        ]);
    }
}
