<?php

// ============================================
// SUBMISSION ENTITY - Represents ONE word submitted
// ============================================
// Think of this like a "Word Answer"
// When student types "CAT" and submits, we create ONE Submission record
// This tracks: which game, what word, how many points

namespace App\Entity;

use App\Repository\SubmissionRepository;
use Doctrine\ORM\Mapping as ORM;

// Tell Symfony: this is a database table called "submission"
#[ORM\Entity(repositoryClass: SubmissionRepository::class)]
#[ORM\Table(name: 'submission')]
class Submission
{
    // ============================================
    // PROPERTIES (Database Columns)
    // ============================================

    // ID - Unique number for each submission (auto-generated)
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Which game does this submission belong to?
    // This links back to the Game table
    #[ORM\ManyToOne(inversedBy: 'submissions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Game $game = null;

    // The word that was submitted
    // Example: "CAT"
    #[ORM\Column(length: 255)]
    private ?string $word = null;

    // How many points this word is worth
    // Example: 3 (because "CAT" has 3 letters)
    #[ORM\Column]
    private ?int $points = 0;

    // When was this word submitted?
    #[ORM\Column]
    private ?\DateTimeImmutable $submittedAt = null;

    // ============================================
    // CONSTRUCTOR - Runs when we create new Submission
    // ============================================
    public function __construct()
    {
        // Set submission time to now
        $this->submittedAt = new \DateTimeImmutable();
    }

    // ============================================
    // GETTER METHODS (Get data)
    // ============================================

    // Get the submission ID
    public function getId(): ?int
    {
        return $this->id;
    }

    // Get which game this belongs to
    public function getGame(): ?Game
    {
        return $this->game;
    }

    // Get the word that was submitted
    public function getWord(): ?string
    {
        return $this->word;
    }

    // Get the points earned
    public function getPoints(): ?int
    {
        return $this->points;
    }

    // Get when it was submitted
    public function getSubmittedAt(): ?\DateTimeImmutable
    {
        return $this->submittedAt;
    }

    // ============================================
    // SETTER METHODS (Set data)
    // ============================================

    // Set which game this belongs to
    public function setGame(?Game $game): static
    {
        $this->game = $game;
        return $this;
    }

    // Set the word
    public function setWord(string $word): static
    {
        // Always store words in UPPERCASE for consistency
        $this->word = strtoupper($word);
        return $this;
    }

    // Set the points
    public function setPoints(int $points): static
    {
        $this->points = $points;
        return $this;
    }

    // Set when it was submitted
    public function setSubmittedAt(\DateTimeImmutable $submittedAt): static
    {
        $this->submittedAt = $submittedAt;
        return $this;
    }
}
