<?php

// This file defines the UserRepository
// Repository = helper class for database queries
// It makes it easy to find, save, and delete users

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

// Extend ServiceEntityRepository - this gives us built-in query methods
// Generic type User means this repository handles User entities
class UserRepository extends ServiceEntityRepository
{
    // Constructor - Symfony calls this automatically
    public function __construct(ManagerRegistry $registry)
    {
        // Tell Symfony we're managing the User entity
        parent::__construct($registry, User::class);
    }

    // ===== CUSTOM QUERY METHODS =====

    // Find a user by their email address
    // Returns the User object if found, null if not found
    public function findByEmail(string $email): ?User
    {
        // Use findOneBy() to find ONE user where email matches
        return $this->findOneBy(['email' => $email]);
    }

    // Find a user by their ID
    // Returns the User object if found, null if not found
    public function findById(int $id): ?User
    {
        return $this->find($id);
    }

    // Get all users sorted by creation date (newest first)
    // Returns array of all User objects
    public function findAllSortedByNewest(): array
    {
        // findBy() with ordering parameter
        // 'createdAt' => 'DESC' means order by creation date, descending
        return $this->findBy([], ['createdAt' => 'DESC']);
    }

    // Get all admin users
    // Returns array of User objects where role = 'ADMIN'
    public function findAllAdmins(): array
    {
        return $this->findBy(['role' => 'ADMIN']);
    }

    // Get all student users
    // Returns array of User objects where role = 'STUDENT'
    public function findAllStudents(): array
    {
        return $this->findBy(['role' => 'STUDENT']);
    }

    // Save a user to the database
    // $flush = true means save immediately, false means save later
    public function save(User $user, bool $flush = false): void
    {
        // Tell Doctrine to persist (prepare) this user
        $this->getEntityManager()->persist($user);

        // If flush is true, execute the save immediately
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    // Delete a user from the database
    // $flush = true means delete immediately
    public function remove(User $user, bool $flush = false): void
    {
        // Tell Doctrine to remove this user
        $this->getEntityManager()->remove($user);

        // If flush is true, execute the delete immediately
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
