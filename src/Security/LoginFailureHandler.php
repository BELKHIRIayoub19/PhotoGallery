<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

class LoginFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public function onAuthenticationFailure(
        Request $request,
        AuthenticationException $exception
    ): Response {
        $session = $request->getSession();

        // إفراغ حالة الخطأ السابقة.
        $session->set('login_account_blocked', false);
        $session->set('login_failed_attempts', 0);

        $email = trim((string) $request->request->get('_username', ''));

        if ($email !== '') {
            $user = $this->userRepository->findOneBy([
                'email' => $email,
            ]);

            if ($user instanceof User) {
                if (!$user->isBlocked()) {
                    $attempts = $user->getFailedAttempts() + 1;
                    $user->setFailedAttempts($attempts);

                    if ($attempts >= 3) {
                        $user->setBlocked(true);
                    }

                    $this->entityManager->flush();
                }

                $session->set(
                    'login_account_blocked',
                    $user->isBlocked()
                );

                $session->set(
                    'login_failed_attempts',
                    $user->getFailedAttempts()
                );
            }
        }

        $session->set(
            SecurityRequestAttributes::AUTHENTICATION_ERROR,
            $exception
        );

        return new RedirectResponse(
            $this->urlGenerator->generate('app_login')
        );
    }
}