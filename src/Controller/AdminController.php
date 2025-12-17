<?php

// This file defines the AdminController
// Admin = Full system control for administrators only

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Leaderboard;
use App\Entity\User;
use App\Repository\GameRepository;
use App\Repository\LeaderboardRepository;
use App\Repository\SubmissionRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// All routes require ADMIN role - regular students cannot access
#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    // ===== ADMIN DASHBOARD =====
    // URL: http://localhost:8000/admin
    // Shows statistics and quick actions
    #[Route('', name: 'app_admin_dashboard')]
    public function dashboard(
        UserRepository $userRepo,
        GameRepository $gameRepo,
        LeaderboardRepository $leaderboardRepo
    ): Response {
        // Count total users (excluding admins)
        $totalUsers = $userRepo->count(['role' => 'STUDENT']);
        
        // Count total games played
        $totalGames = $gameRepo->count([]);
        
    // Calculate average score from all finished games
    // NOTE: Game status uses 'playing' and 'finished' in the codebase
    $allGames = $gameRepo->findBy(['status' => 'finished']);
        $avgScore = 0;
        if (count($allGames) > 0) {
            $totalScore = array_sum(array_map(fn($game) => $game->getScore(), $allGames));
            $avgScore = round($totalScore / count($allGames), 1);
        }
        
        // Get leaderboard entries count
        $leaderboardCount = $leaderboardRepo->count([]);

        // Render admin dashboard with statistics
        return $this->render('admin/dashboard.html.twig', [
            'total_users' => $totalUsers,
            'total_games' => $totalGames,
            'avg_score' => $avgScore,
            'leaderboard_count' => $leaderboardCount,
        ]);
    }
    
    // List all users
    // URL: http://localhost:8000/admin/users
    #[Route('/users', name: 'app_admin_users')]
    public function listUsers(UserRepository $userRepo): Response
    {
        // Get all users from database, ordered by creation date
        $users = $userRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/users/list.html.twig', [
            'users' => $users,
        ]);
    }

    // Create new user
    // URL: http://localhost:8000/admin/users/create
    #[Route('/users/create', name: 'app_admin_user_create')]
    public function createUser(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        // Check if form was submitted (POST request)
        if ($request->isMethod('POST')) {
            // Get form data
            $email = $request->request->get('email');
            $password = $request->request->get('password');
            $name = $request->request->get('name');
            $role = $request->request->get('role', 'STUDENT');

            // Create new user entity
            $user = new User();
            $user->setEmail($email);
            $user->setName($name);
            $user->setRole($role);
            
            // Hash the password before saving
            $hashedPassword = $passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);

            // Save to database
            $em->persist($user);
            $em->flush();

            // Show success message and redirect to users list
            $this->addFlash('success', 'User created successfully!');
            return $this->redirectToRoute('app_admin_users');
        }

        // Show create user form (GET request)
        return $this->render('admin/users/create.html.twig');
    }

    // Edit existing user
    // URL: http://localhost:8000/admin/users/edit/{id}
    #[Route('/users/edit/{id}', name: 'app_admin_user_edit')]
    public function editUser(
        User $user,
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        // Check if form was submitted (POST request)
        if ($request->isMethod('POST')) {
            // Update user data from form
            $user->setEmail($request->request->get('email'));
            $user->setName($request->request->get('name'));
            $user->setRole($request->request->get('role'));

            // Only update password if a new one was provided
            $newPassword = $request->request->get('password');
            if (!empty($newPassword)) {
                $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
                $user->setPassword($hashedPassword);
            }

            // Save changes to database
            $em->flush();

            // Show success message and redirect
            $this->addFlash('success', 'User updated successfully!');
            return $this->redirectToRoute('app_admin_users');
        }

        // Show edit form with current user data (GET request)
        return $this->render('admin/users/edit.html.twig', [
            'user' => $user,
        ]);
    }

    // Delete user
    // URL: http://localhost:8000/admin/users/delete/{id}
    #[Route('/users/delete/{id}', name: 'app_admin_user_delete')]
    public function deleteUser(
        User $user,
        EntityManagerInterface $em
    ): Response {
        // Prevent admin from deleting themselves
        if ($user === $this->getUser()) {
            $this->addFlash('error', 'You cannot delete your own account!');
            return $this->redirectToRoute('app_admin_users');
        }

        // Delete user from database
        // Note: Cascade delete will remove all associated games and submissions
        $em->remove($user);
        $em->flush();

        // Show success message and redirect
        $this->addFlash('success', 'User deleted successfully!');
        return $this->redirectToRoute('app_admin_users');
    }

    // ===== GAME MANAGEMENT =====
    
    // List all games
    // URL: http://localhost:8000/admin/games
    #[Route('/games', name: 'app_admin_games')]
    public function listGames(GameRepository $gameRepo): Response
    {
        // Get all games with user information, ordered by newest first
        $games = $gameRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/games/list.html.twig', [
            'games' => $games,
        ]);
    }

    // View game details
    // URL: http://localhost:8000/admin/games/view/{id}
    #[Route('/games/view/{id}', name: 'app_admin_game_view')]
    public function viewGame(Game $game): Response
    {
        // Show detailed game information including all submissions
        return $this->render('admin/games/view.html.twig', [
            'game' => $game,
        ]);
    }

    // Edit game score
    // URL: http://localhost:8000/admin/games/edit/{id}
    #[Route('/games/edit/{id}', name: 'app_admin_game_edit')]
    public function editGame(
        Game $game,
        Request $request,
        EntityManagerInterface $em,
        \App\Repository\LeaderboardRepository $leaderboardRepo,
        \App\Service\LeaderboardService $leaderboardService
    ): Response {
        // Check if form was submitted
        if ($request->isMethod('POST')) {
            // Update game score
            $newScore = (int) $request->request->get('score');
            $game->setScore($newScore);

            // Save changes to game
            $em->flush();

            // Update leaderboard using the service (centralized logic)
            $leaderboardService->updateLeaderboardForGame($game);

            $this->addFlash('success', 'Game score updated successfully!');
            return $this->redirectToRoute('app_admin_games');
        }

        // Show edit form
        return $this->render('admin/games/edit.html.twig', [
            'game' => $game,
        ]);
    }

    // Delete game
    // URL: http://localhost:8000/admin/games/delete/{id}
    #[Route('/games/delete/{id}', name: 'app_admin_game_delete')]
    public function deleteGame(
        Game $game,
        EntityManagerInterface $em
    ): Response {
        // Delete game from database
        // Cascade will remove all submissions for this game
        $em->remove($game);
        $em->flush();

        $this->addFlash('success', 'Game deleted successfully!');
        return $this->redirectToRoute('app_admin_games');
    }

    // ===== LEADERBOARD MANAGEMENT =====
    
    // List all leaderboard entries
    // URL: http://localhost:8000/admin/leaderboard
    #[Route('/leaderboard', name: 'app_admin_leaderboard')]
    public function listLeaderboard(LeaderboardRepository $leaderboardRepo): Response
    {
        // Get all leaderboard entries, ordered by score
        $entries = $leaderboardRepo->findBy([], ['totalScore' => 'DESC', 'createdAt' => 'ASC']);

        return $this->render('admin/leaderboard/list.html.twig', [
            'entries' => $entries,
        ]);
    }

    // Edit leaderboard entry
    // URL: http://localhost:8000/admin/leaderboard/edit/{id}
    #[Route('/leaderboard/edit/{id}', name: 'app_admin_leaderboard_edit')]
    public function editLeaderboard(
        Leaderboard $entry,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        // Check if form was submitted
        if ($request->isMethod('POST')) {
            // Update leaderboard score
            $newScore = (int) $request->request->get('score');
            $entry->setTotalScore($newScore);

            // Save changes
            $em->flush();

            $this->addFlash('success', 'Leaderboard entry updated successfully!');
            return $this->redirectToRoute('app_admin_leaderboard');
        }

        // Show edit form
        return $this->render('admin/leaderboard/edit.html.twig', [
            'entry' => $entry,
        ]);
    }

    // Delete leaderboard entry
    // URL: http://localhost:8000/admin/leaderboard/delete/{id}
    #[Route('/leaderboard/delete/{id}', name: 'app_admin_leaderboard_delete')]
    public function deleteLeaderboard(
        Leaderboard $entry,
        EntityManagerInterface $em
    ): Response {
        // Remove leaderboard entry
        $em->remove($entry);
        $em->flush();

        $this->addFlash('success', 'Leaderboard entry deleted successfully!');
        return $this->redirectToRoute('app_admin_leaderboard');
    }

    // Clear entire leaderboard
    // URL: http://localhost:8000/admin/leaderboard/clear
    #[Route('/leaderboard/clear', name: 'app_admin_leaderboard_clear')]
    public function clearLeaderboard(
        LeaderboardRepository $leaderboardRepo,
        EntityManagerInterface $em
    ): Response {
        // Get all leaderboard entries
        $entries = $leaderboardRepo->findAll();

        // Delete each entry
        foreach ($entries as $entry) {
            $em->remove($entry);
        }
        
        // Save all changes
        $em->flush();

        $this->addFlash('success', 'Leaderboard cleared successfully!');
        return $this->redirectToRoute('app_admin_leaderboard');
    }

}
