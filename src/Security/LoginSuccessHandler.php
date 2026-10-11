<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token
    ): Response {
        $user = $token->getUser();

        if ($user instanceof User) {
            $user->setFailedAttempts(0);
            $this->entityManager->flush();
        }

        $session = $request->getSession();
        $session->remove('login_account_blocked');
        $session->remove('login_failed_attempts');

        if ($user instanceof User &&
            in_array('ROLE_ADMIN', $user->getRoles(), true)
        ) {
            return new RedirectResponse(
                $this->urlGenerator->generate('app_admin')
            );
        }

        return new RedirectResponse(
            $this->urlGenerator->generate('app_home')
        );
    }
}