<?php

// ============================================
// SUBMISSION REPOSITORY - Helper for Submission database queries
// ============================================
// This class helps us find, save, and delete Submission records
// Think of it as a "Word Submission Database Manager"

namespace App\Repository;

use App\Entity\Submission;
use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

// This repository manages Submission entities
class SubmissionRepository extends ServiceEntityRepository
{
    // Constructor - Symfony calls this automatically
    public function __construct(ManagerRegistry $registry)
    {
        // Tell parent we're managing Submission entities
        parent::__construct($registry, Submission::class);
    }

    // ============================================
    // SAVE & DELETE METHODS
    // ============================================

    // Save a submission to the database
    public function save(Submission $submission, bool $flush = false): void
    {
        // Prepare the submission for saving
        $this->getEntityManager()->persist($submission);

        // If flush is true, save to database now
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    // Delete a submission from database
    public function remove(Submission $submission, bool $flush = false): void
    {
        // Mark submission for deletion
        $this->getEntityManager()->remove($submission);

        // If flush is true, delete from database now
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    // ============================================
    // FIND METHODS (Query the database)
    // ============================================

    // Find all submissions for a specific game
    // Returns array of Submission objects
    // Ordered by newest first
    public function findByGame(Game $game): array
    {
        return $this->findBy(
            ['game' => $game],
            ['submittedAt' => 'DESC']
        );
    }

    // Check if a word has already been submitted in a game
    // Returns Submission if found, null if not
    public function findWordInGame(Game $game, string $word): ?Submission
    {
        // Convert word to uppercase for comparison
        $word = strtoupper($word);

        // Find ONE submission matching game and word
        return $this->findOneBy([
            'game' => $game,
            'word' => $word
        ]);
    }

    // Check if word was already submitted (returns true/false)
    public function isWordAlreadySubmitted(Game $game, string $word): bool
    {
        // If we find a submission, word was already submitted
        $submission = $this->findWordInGame($game, $word);
        return $submission !== null;
    }
}
