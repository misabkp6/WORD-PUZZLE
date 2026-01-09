<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    public function save(Game $game, bool $flush = false): void
    {
        $this->getEntityManager()->persist($game);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Game $game, bool $flush = false): void
    {
        $this->getEntityManager()->remove($game);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByUser(User $user): array
    {
        return $this->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );
    }

    public function findActiveGames(): array
    {
        return $this->findBy(['status' => 'playing']);
    }

    public function findFinishedGames(): array
    {
        return $this->findBy(['status' => 'finished']);
    }

    public function findLatestGameByUser(User $user): ?Game
    {
        return $this->findOneBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );
    }

    public function findActiveGameByUser(User $user): ?Game
    {
        return $this->findOneBy([
            'user' => $user,
            'status' => 'playing'
        ]);
    }
}
