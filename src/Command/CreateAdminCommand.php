<?php

// This command creates an admin user
// Run with: php bin/console app:create-admin

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

// Define the command name and description
#[AsCommand(
    name: 'app:create-admin',
    description: 'Create an admin user',
)]
class CreateAdminCommand extends Command
{
    // Constructor - inject dependencies
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository
    ) {
        parent::__construct();
    }

    // Execute the command
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Create a nice console output style
        $io = new SymfonyStyle($input, $output);

        // Admin credentials
        $email = 'admin@gmail.com';
        $password = '123';
        $name = 'Admin User';

        // Check if admin already exists
        $existingAdmin = $this->userRepository->findByEmail($email);
        
        if ($existingAdmin) {
            $io->warning('Admin user already exists with email: ' . $email);
            return Command::SUCCESS;
        }

        // Create new admin user
        $admin = new User();
        $admin->setEmail($email);
        $admin->setName($name);
        $admin->setRole('ADMIN');
        
        // Hash the password for security
        $hashedPassword = $this->passwordHasher->hashPassword($admin, $password);
        $admin->setPassword($hashedPassword);

        // Save to database
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        // Show success message
        $io->success('Admin user created successfully!');
        $io->table(
            ['Field', 'Value'],
            [
                ['Email', $email],
                ['Password', $password],
                ['Name', $name],
                ['Role', 'ADMIN'],
            ]
        );

        return Command::SUCCESS;
    }
}
