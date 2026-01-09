<?php

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GameRepository::class)]
#[ORM\Table(name: 'game')]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private ?string $puzzleLetters = null;

    #[ORM\Column(length: 255)]
    private ?string $usedLetters = '';

    #[ORM\Column]
    private ?int $score = 0;

    #[ORM\Column(length: 50)]
    private ?string $status = 'playing';

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: Submission::class, mappedBy: 'game', orphanRemoval: true)]
    private Collection $submissions;

    public function __construct()
    {
        $this->submissions = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getPuzzleLetters(): ?string
    {
        return $this->puzzleLetters;
    }

    public function getUsedLetters(): ?string
    {
        return $this->usedLetters;
    }

    public function getScore(): ?int
    {
        return $this->score;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getSubmissions(): Collection
    {
        return $this->submissions;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function setPuzzleLetters(string $puzzleLetters): static
    {
        $this->puzzleLetters = $puzzleLetters;
        return $this;
    }

    public function setUsedLetters(string $usedLetters): static
    {
        $this->usedLetters = $usedLetters;
        return $this;
    }

    public function setScore(int $score): static
    {
        $this->score = $score;
        return $this;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getAvailableLetters(): string
    {
        $puzzle = str_split(strtoupper($this->puzzleLetters));
        $used = str_split(strtoupper($this->usedLetters ?? ''));
        $available = $puzzle;

        foreach ($used as $letter) {
            $key = array_search($letter, $available);
            if ($key !== false) {
                unset($available[$key]);
            }
        }

        return implode('', $available);
    }

    public function isPlayable(): bool
    {
        $availableCount = strlen($this->getAvailableLetters());
        return $this->status === 'playing' && $availableCount >= 3;
    }

    public function addSubmission(Submission $submission): static
    {
        if (!$this->submissions->contains($submission)) {
            $this->submissions->add($submission);
            $submission->setGame($this);
        }

        return $this;
    }

    public function removeSubmission(Submission $submission): static
    {
        if ($this->submissions->removeElement($submission)) {
            if ($submission->getGame() === $this) {
                $submission->setGame(null);
            }
        }

        return $this;
    }
}
