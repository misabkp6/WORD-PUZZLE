<?php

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

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('', name: 'app_admin_dashboard')]
    public function dashboard(
        UserRepository $userRepo,
        GameRepository $gameRepo,
        LeaderboardRepository $leaderboardRepo
    ): Response {
        $totalUsers = $userRepo->count(['role' => 'STUDENT']);
        $totalGames = $gameRepo->count([]);

        $allGames = $gameRepo->findBy(['status' => 'finished']);
        $avgScore = 0;
        if (count($allGames) > 0) {
            $totalScore = array_sum(array_map(fn($game) => $game->getScore(), $allGames));
            $avgScore = round($totalScore / count($allGames), 1);
        }

        $leaderboardCount = $leaderboardRepo->count([]);

        return $this->render('admin/dashboard.html.twig', [
            'total_users' => $totalUsers,
            'total_games' => $totalGames,
            'avg_score' => $avgScore,
            'leaderboard_count' => $leaderboardCount,
        ]);
    }
    
    #[Route('/users', name: 'app_admin_users')]
    public function listUsers(UserRepository $userRepo): Response
    {
        $users = $userRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/users/list.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/users/create', name: 'app_admin_user_create')]
    public function createUser(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        if ($request->isMethod('POST')) {
            $email = $request->request->get('email');
            $password = $request->request->get('password');
            $name = $request->request->get('name');
            $role = $request->request->get('role', 'STUDENT');

            $user = new User();
            $user->setEmail($email);
            $user->setName($name);
            $user->setRole($role);
            
            $hashedPassword = $passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);

            $em->persist($user);
            $em->flush();

            $this->addFlash('success', 'User created successfully!');
            return $this->redirectToRoute('app_admin_users');
        }

        return $this->render('admin/users/create.html.twig');
    }

    #[Route('/users/edit/{id}', name: 'app_admin_user_edit')]
    public function editUser(
        User $user,
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        if ($request->isMethod('POST')) {
            $user->setEmail($request->request->get('email'));
            $user->setName($request->request->get('name'));
            $user->setRole($request->request->get('role'));

            $newPassword = $request->request->get('password');
            if (!empty($newPassword)) {
                $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
                $user->setPassword($hashedPassword);
            }

            $em->flush();

            $this->addFlash('success', 'User updated successfully!');
            return $this->redirectToRoute('app_admin_users');
        }

        return $this->render('admin/users/edit.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/users/delete/{id}', name: 'app_admin_user_delete')]
    public function deleteUser(
        User $user,
        EntityManagerInterface $em
    ): Response {
        if ($user === $this->getUser()) {
            $this->addFlash('error', 'You cannot delete your own account!');
            return $this->redirectToRoute('app_admin_users');
        }

        $em->remove($user);
        $em->flush();

        $this->addFlash('success', 'User deleted successfully!');
        return $this->redirectToRoute('app_admin_users');
    }

    #[Route('/games', name: 'app_admin_games')]
    public function listGames(GameRepository $gameRepo): Response
    {
        $games = $gameRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/games/list.html.twig', [
            'games' => $games,
        ]);
    }

    #[Route('/games/view/{id}', name: 'app_admin_game_view')]
    public function viewGame(Game $game): Response
    {
        return $this->render('admin/games/view.html.twig', [
            'game' => $game,
        ]);
    }

    #[Route('/games/edit/{id}', name: 'app_admin_game_edit')]
    public function editGame(
        Game $game,
        Request $request,
        EntityManagerInterface $em,
        \App\Repository\LeaderboardRepository $leaderboardRepo,
        \App\Service\LeaderboardService $leaderboardService
    ): Response {
        if ($request->isMethod('POST')) {
            $newScore = (int) $request->request->get('score');
            $game->setScore($newScore);

            $em->flush();

            $leaderboardService->updateLeaderboardForGame($game);

            $this->addFlash('success', 'Game score updated successfully!');
            return $this->redirectToRoute('app_admin_games');
        }

        return $this->render('admin/games/edit.html.twig', [
            'game' => $game,
        ]);
    }

    #[Route('/games/delete/{id}', name: 'app_admin_game_delete')]
    public function deleteGame(
        Game $game,
        EntityManagerInterface $em
    ): Response {
        $em->remove($game);
        $em->flush();

        $this->addFlash('success', 'Game deleted successfully!');
        return $this->redirectToRoute('app_admin_games');
    }

    #[Route('/leaderboard', name: 'app_admin_leaderboard')]
    public function listLeaderboard(LeaderboardRepository $leaderboardRepo): Response
    {
        $entries = $leaderboardRepo->findBy([], ['totalScore' => 'DESC', 'createdAt' => 'ASC']);

        return $this->render('admin/leaderboard/list.html.twig', [
            'entries' => $entries,
        ]);
    }

    #[Route('/leaderboard/edit/{id}', name: 'app_admin_leaderboard_edit')]
    public function editLeaderboard(
        Leaderboard $entry,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if ($request->isMethod('POST')) {
            $newScore = (int) $request->request->get('score');
            $entry->setTotalScore($newScore);

            $em->flush();

            $this->addFlash('success', 'Leaderboard entry updated successfully!');
            return $this->redirectToRoute('app_admin_leaderboard');
        }

        return $this->render('admin/leaderboard/edit.html.twig', [
            'entry' => $entry,
        ]);
    }

    #[Route('/leaderboard/delete/{id}', name: 'app_admin_leaderboard_delete')]
    public function deleteLeaderboard(
        Leaderboard $entry,
        EntityManagerInterface $em
    ): Response {
        $em->remove($entry);
        $em->flush();

        $this->addFlash('success', 'Leaderboard entry deleted successfully!');
        return $this->redirectToRoute('app_admin_leaderboard');
    }

    #[Route('/leaderboard/clear', name: 'app_admin_leaderboard_clear')]
    public function clearLeaderboard(
        LeaderboardRepository $leaderboardRepo,
        EntityManagerInterface $em
    ): Response {
        $entries = $leaderboardRepo->findAll();

        foreach ($entries as $entry) {
            $em->remove($entry);
        }
        
        $em->flush();

        $this->addFlash('success', 'Leaderboard cleared successfully!');
        return $this->redirectToRoute('app_admin_leaderboard');
    }

}
