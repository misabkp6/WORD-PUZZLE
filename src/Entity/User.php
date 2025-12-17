<?php

// This file defines the User entity
// An Entity is a class that represents a database table
// Each property becomes a column in the database

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

// This attribute tells Symfony this class is a database entity
// It will be stored in the "user" table
// It uses UserRepository for database queries
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    // Primary key - unique identifier for each user
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Email column - stores user's email address
    // length: 255 means maximum 255 characters
    // unique: true means no two users can have same email
    #[ORM\Column(length: 255, unique: true)]
    private ?string $email = null;

    // Password column - stores hashed password (never plain text!)
    #[ORM\Column(length: 255)]
    private ?string $password = null;

    // Name column - stores user's full name
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    // Role column - defines if user is STUDENT or ADMIN
    // default is 'STUDENT'
    #[ORM\Column(length: 50)]
    private ?string $role = 'STUDENT';

    // Created at - timestamp when user registered
    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    // Constructor - runs when creating a new user
    public function __construct()
    {
        // Set creation time to NOW
        $this->createdAt = new \DateTimeImmutable();
    }

    // ===== GETTER METHODS (get data) =====

    // Get user's unique ID
    public function getId(): ?int
    {
        return $this->id;
    }

    // Get user's email
    public function getEmail(): ?string
    {
        return $this->email;
    }

    // Get user's password (hashed)
    public function getPassword(): ?string
    {
        return $this->password;
    }

    // Get user's full name
    public function getName(): ?string
    {
        return $this->name;
    }

    // Get user's role (STUDENT or ADMIN)
    public function getRole(): ?string
    {
        return $this->role;
    }

    // Get creation timestamp
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    // ===== SETTER METHODS (set data) =====

    // Set user's email
    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;  // Return $this to allow method chaining
    }

    // Set user's password (should be hashed before calling this)
    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    // Set user's name
    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    // Set user's role (STUDENT or ADMIN)
    public function setRole(string $role): static
    {
        $this->role = $role;
        return $this;
    }

    // ===== SECURITY INTERFACE METHODS =====
    // These are required by Symfony's UserInterface

    // Get user identifier (email in this case)
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    // Get roles as array (Symfony requires array of roles)
    public function getRoles(): array
    {
        // Symfony requires roles to have ROLE_ prefix
        // If role is 'ADMIN', return ['ROLE_ADMIN']
        // If role is 'STUDENT', return ['ROLE_STUDENT']
        return ['ROLE_' . $this->role];
    }

    // Erase sensitive data (passwords)
    // Symfony calls this after authentication for security
    public function eraseCredentials(): void
    {
        // We don't need to do anything here since we're hashing passwords
    }

    // ===== HELPER METHODS =====

    // Check if user is an admin
    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    // Check if user is a student
    public function isStudent(): bool
    {
        return $this->role === 'STUDENT';
    }
}
