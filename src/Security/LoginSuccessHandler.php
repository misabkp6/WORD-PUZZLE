<?php

// This file handles what happens after a successful login
// It redirects users to different pages based on their role

namespace App\Security;

use App\Entity\User;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    // Router is needed to generate URLs
    private RouterInterface $router;

    // Constructor - inject the router service
    public function __construct(RouterInterface $router)
    {
        $this->router = $router;
    }

    // This method is called after successful login
    public function onAuthenticationSuccess(Request $request, TokenInterface $token): RedirectResponse
    {
        // Get the logged-in user from the token
        $user = $token->getUser();

        // Make sure we have a User object
        if (!$user instanceof User) {
            // If not, redirect to home page
            return new RedirectResponse($this->router->generate('app_home'));
        }

        // Check if user is an admin
        if ($user->isAdmin()) {
            // Redirect admin users to admin dashboard
            return new RedirectResponse($this->router->generate('app_admin_dashboard'));
        }

        // For all other users (students), redirect to student dashboard
        return new RedirectResponse($this->router->generate('app_dashboard'));
    }
}
