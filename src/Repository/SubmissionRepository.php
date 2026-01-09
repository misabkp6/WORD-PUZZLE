<?php

namespace App\Repository;

use App\Entity\Submission;
use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SubmissionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Submission::class);
    }

    public function save(Submission $submission, bool $flush = false): void
    {
        $this->getEntityManager()->persist($submission);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Submission $submission, bool $flush = false): void
    {
        $this->getEntityManager()->remove($submission);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByGame(Game $game): array
    {
        return $this->findBy(
            ['game' => $game],
            ['submittedAt' => 'DESC']
        );
    }

    public function findWordInGame(Game $game, string $word): ?Submission
    {
        $word = strtoupper($word);

        return $this->findOneBy([
            'game' => $game,
            'word' => $word
        ]);
    }

    public function isWordAlreadySubmitted(Game $game, string $word): bool
    {
        $submission = $this->findWordInGame($game, $word);
        return $submission !== null;
    }
}
