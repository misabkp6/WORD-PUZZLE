<?php

// This file defines the SecurityController
// Controller = handles web requests and returns responses
// Security = all login/logout/register related requests

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

// Route prefix - all routes in this controller start with /auth
#[Route('/auth')]
class SecurityController extends AbstractController
{
    // ===== LOGIN ROUTE =====
    // URL: http://localhost:8000/auth/login
    // Method: GET (show form) or POST (process form)
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Get any login errors if authentication failed
        $error = $authenticationUtils->getLastAuthenticationError();

        // Get the last email entered by user (if they tried to login)
        $lastEmail = $authenticationUtils->getLastUsername();

        // Render the login template and pass error/email
        return $this->render('security/login.html.twig', [
            'last_email' => $lastEmail,
            'error' => $error,
        ]);
    }

    // ===== LOGOUT ROUTE =====
    // URL: http://localhost:8000/auth/logout
    // This route is handled by Symfony's security system automatically
    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        // This method is never executed because logout is handled by security.yaml
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    // ===== REGISTER ROUTE =====
    // URL: http://localhost:8000/auth/register
    // Method: GET (show form) or POST (create new user)
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository
    ): Response {
        // If request method is POST, process the form
        if ($request->isMethod('POST')) {
            // Get form data from the request
            $email = $request->request->get('email');
            $name = $request->request->get('name');
            $password = $request->request->get('password');
            $passwordConfirm = $request->request->get('password_confirm');

            // ===== VALIDATION =====

            // Check if email is empty
            if (empty($email)) {
                $this->addFlash('error', 'Email is required');
                return $this->redirectToRoute('app_register');
            }

            // Check if email is valid format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->addFlash('error', 'Please enter a valid email');
                return $this->redirectToRoute('app_register');
            }

            // Check if email already exists in database
            $existingUser = $userRepository->findByEmail($email);
            if ($existingUser) {
                $this->addFlash('error', 'Email already registered. Please login instead.');
                return $this->redirectToRoute('app_login');
            }

            // Check if name is empty
            if (empty($name)) {
                $this->addFlash('error', 'Name is required');
                return $this->redirectToRoute('app_register');
            }

            // Check if password is empty
            if (empty($password)) {
                $this->addFlash('error', 'Password is required');
                return $this->redirectToRoute('app_register');
            }

            // Check if password is at least 6 characters
            if (strlen($password) < 6) {
                $this->addFlash('error', 'Password must be at least 6 characters');
                return $this->redirectToRoute('app_register');
            }

            // Check if passwords match
            if ($password !== $passwordConfirm) {
                $this->addFlash('error', 'Passwords do not match');
                return $this->redirectToRoute('app_register');
            }

            // ===== CREATE NEW USER =====

            // Create a new User entity
            $user = new User();
            $user->setEmail($email);
            $user->setName($name);
            $user->setRole('STUDENT');  // New users are always students

            // Hash the password for security (never store plain passwords!)
            $hashedPassword = $passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);

            // Save user to database
            $entityManager->persist($user);
            $entityManager->flush();

            // Show success message
            $this->addFlash('success', 'Registration successful! Please login.');

            // Redirect to login page
            return $this->redirectToRoute('app_login');
        }

        // If GET request, just show the register form
        return $this->render('security/register.html.twig');
    }
}
