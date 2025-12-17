<?php

// ============================================
// GAME REPOSITORY - Helper for Game database queries
// ============================================
// This class helps us find, save, and delete Game records
// Think of it as a "Game Database Manager"

namespace App\Repository;

use App\Entity\Game;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

// This repository manages Game entities
class GameRepository extends ServiceEntityRepository
{
    // Constructor - Symfony calls this automatically
    public function __construct(ManagerRegistry $registry)
    {
        // Tell parent we're managing Game entities
        parent::__construct($registry, Game::class);
    }

    // SAVE & DELETE METHODS

    // Save a game to the database
    // $flush = true means "save immediately"
    public function save(Game $game, bool $flush = false): void
    {
        // Prepare the game for saving
        $this->getEntityManager()->persist($game);

        // If flush is true, save to database now
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    // Delete a game from database
    public function remove(Game $game, bool $flush = false): void
    {
        // Mark game for deletion
        $this->getEntityManager()->remove($game);

        // If flush is true, delete from database now
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    // FIND METHODS (Query the database)

    // Find all games for a specific user
    // Returns array of Game objects
    public function findByUser(User $user): array
    {
        // Find all games where user matches
        // Order by newest first
        return $this->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );
    }

    // Find all "playing" games (not finished yet)
    public function findActiveGames(): array
    {
        return $this->findBy(['status' => 'playing']);
    }

    // Find all finished games
    public function findFinishedGames(): array
    {
        return $this->findBy(['status' => 'finished']);
    }

    // Find user's most recent game
    public function findLatestGameByUser(User $user): ?Game
    {
        // Find ONE game where user matches
        // Order by newest first
        // Return null if no games found
        return $this->findOneBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );
    }

    // Find user's currently playing game (if any)
    public function findActiveGameByUser(User $user): ?Game
    {
        return $this->findOneBy([
            'user' => $user,
            'status' => 'playing'
        ]);
    }
}
