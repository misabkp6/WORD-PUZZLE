<?php

// ============================================
// LEADERBOARD ENTITY - Represents TOP scores
// ============================================
// Think of this like a "Hall of Fame" entry
// When a game finishes with a high score, we save it here
// This shows the TOP 10 best games ever played

namespace App\Entity;

use App\Repository\LeaderboardRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

// Tell Symfony: this is a database table called "leaderboard"
#[ORM\Entity(repositoryClass: LeaderboardRepository::class)]
#[ORM\Table(name: 'leaderboard')]
class Leaderboard
{  
    // PROPERTIES (Database Columns)

    // ID - Unique number for each leaderboard entry (auto-generated)
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Which user achieved this score?
    // This links to the User table
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    // Which game is this score from?
    // This links to the Game table
    #[ORM\ManyToOne(targetEntity: Game::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Game $game = null;

    // List of all words submitted in that game
    // Stored as JSON array: ["CAT", "DOG", "BIRD"]
    #[ORM\Column(type: Types::JSON)]
    private array $words = [];

    // Total score from that game
    // Example: 12 (if they made words totaling 12 points)
    #[ORM\Column]
    private ?int $totalScore = 0;

    // When was this score achieved?
    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    // CONSTRUCTOR - Runs when we create new Leaderboard entry
    public function __construct()
    {
        // Set creation time to now
        $this->createdAt = new \DateTimeImmutable();
    }

    // GETTER METHODS (Get data)
    // Get the leaderboard entry ID
    public function getId(): ?int
    {
        return $this->id;
    }

    // Get which user achieved this score
    public function getUser(): ?User
    {
        return $this->user;
    }

    // Get which game this score is from
    public function getGame(): ?Game
    {
        return $this->game;
    }

    // Get the list of words
    // Returns array: ["CAT", "DOG", "BIRD"]
    public function getWords(): array
    {
        return $this->words;
    }

    // Get the total score
    public function getTotalScore(): ?int
    {
        return $this->totalScore;
    }

    // Get when this was achieved
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    // SETTER METHODS (Set data)

    // Set which user achieved this score
    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    // Set which game this is from
    public function setGame(?Game $game): static
    {
        $this->game = $game;
        return $this;
    }

    // Set the list of words
    public function setWords(array $words): static
    {
        $this->words = $words;
        return $this;
    }

    // Set the total score
    public function setTotalScore(int $totalScore): static
    {
        $this->totalScore = $totalScore;
        return $this;
    }

    // Set when this was created
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    // HELPER METHODS (Useful functions)

    // Get number of words submitted
    // Example: if words = ["CAT", "DOG"], returns 2
    public function getWordCount(): int
    {
        return count($this->words);
    }

    // Get words as a comma-separated string
    // Example: "CAT, DOG, BIRD"
    public function getWordsAsString(): string
    {
        return implode(', ', $this->words);
    }
}
