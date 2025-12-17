<?php

// GAME ENTITY - Represents ONE puzzle game session
// Think of this like a "Game Session" or "Match"
// When a student clicks "Play Game", we create ONE Game record
// This tracks: what letters they got, what they used, their score

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

// Tell Symfony: this is a database table called "game"
#[ORM\Entity(repositoryClass: GameRepository::class)]
#[ORM\Table(name: 'game')]
class Game
{
    // PROPERTIES (Database Columns)

    // ID - Unique number for each game (auto-generated)
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Which user is playing this game?
    // This links to the User table
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    // The random letters for this puzzle
    // Example: "AELRTXB"
    #[ORM\Column(length: 255)]
    private ?string $puzzleLetters = null;

    // Letters that have been used up
    // Example: "ART" (if user submitted the word "ART")
    #[ORM\Column(length: 255)]
    private ?string $usedLetters = '';

    // Total score so far
    // Example: 9 (if they scored 3+3+3 from three words)
    #[ORM\Column]
    private ?int $score = 0;

    // Is game still going? "playing" or "finished"
    #[ORM\Column(length: 50)]
    private ?string $status = 'playing';

    // When was this game created?
    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    // When was this game last updated?
    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    // List of all words submitted in THIS game
    // This is a "collection" - like an array of Submission objects
    #[ORM\OneToMany(targetEntity: Submission::class, mappedBy: 'game', orphanRemoval: true)]
    private Collection $submissions;

    // CONSTRUCTOR - Runs when we create new Game
    public function __construct()
    {
        // Initialize the submissions as empty array
        $this->submissions = new ArrayCollection();
        
        // Set creation time to now
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    // GETTER METHODS (Get data)

    // Get the game ID
    public function getId(): ?int
    {
        return $this->id;
    }

    // Get which user is playing
    public function getUser(): ?User
    {
        return $this->user;
    }

    // Get the puzzle letters (e.g., "AELRTXB")
    public function getPuzzleLetters(): ?string
    {
        return $this->puzzleLetters;
    }

    // Get letters that have been used
    public function getUsedLetters(): ?string
    {
        return $this->usedLetters;
    }

    // Get current score
    public function getScore(): ?int
    {
        return $this->score;
    }

    // Get game status ("playing" or "finished")
    public function getStatus(): ?string
    {
        return $this->status;
    }

    // Get when game was created
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    // Get when game was last updated
    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // Get all word submissions for this game
    public function getSubmissions(): Collection
    {
        return $this->submissions;
    }

    // SETTER METHODS (Set data)
    // Set which user is playing
    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    // Set the puzzle letters
    public function setPuzzleLetters(string $puzzleLetters): static
    {
        $this->puzzleLetters = $puzzleLetters;
        return $this;
    }

    // Set used letters
    public function setUsedLetters(string $usedLetters): static
    {
        $this->usedLetters = $usedLetters;
        return $this;
    }

    // Set score
    public function setScore(int $score): static
    {
        $this->score = $score;
        return $this;
    }

    // Set game status
    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    // Update the "updated at" timestamp
    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    // HELPER METHODS (Useful functions)

    // Calculate which letters are still available
    // Example: puzzleLetters = "AELRTXB", usedLetters = "ART"
    // Result: "ELXB" (A, R, T are used up)
    public function getAvailableLetters(): string
    {
        // Convert puzzle letters to array
        // "AELRTXB" becomes ['A','E','L','R','T','X','B']
        $puzzle = str_split(strtoupper($this->puzzleLetters));
        
        // Convert used letters to array
        // "ART" becomes ['A','R','T']
        $used = str_split(strtoupper($this->usedLetters ?? ''));
        
        // Make a copy of puzzle letters
        $available = $puzzle;
        
        // Remove each used letter from available
        foreach ($used as $letter) {
            // Find position of this letter in available array
            $key = array_search($letter, $available);
            
            // If found, remove it
            if ($key !== false) {
                unset($available[$key]);
            }
        }
        
        // Convert array back to string
        // ['E','L','X','B'] becomes "ELXB"
        return implode('', $available);
    }

    // Check if game can still be played
    // Check if game can still be played
    // Returns true if status is "playing" AND there are enough letters left
    // according to the minimum word length rule (minimum 3 letters).
    public function isPlayable(): bool
    {
        $availableCount = strlen($this->getAvailableLetters());

        // Game is playable only if it's in 'playing' state and there are
        // at least 3 letters remaining (so a valid word can be formed).
        return $this->status === 'playing' && $availableCount >= 3;
    }

    // Add a submission to this game
    public function addSubmission(Submission $submission): static
    {
        // Check if this submission is already in the list
        if (!$this->submissions->contains($submission)) {
            // Add it to the list
            $this->submissions->add($submission);
            
            // Set this game as the submission's game
            $submission->setGame($this);
        }

        return $this;
    }

    // Remove a submission from this game
    public function removeSubmission(Submission $submission): static
    {
        // Remove from the list
        if ($this->submissions->removeElement($submission)) {
            // If this was the submission's game, clear it
            if ($submission->getGame() === $this) {
                $submission->setGame(null);
            }
        }

        return $this;
    }
}
