<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(
        Request $request,
        AuthenticationUtils $authenticationUtils,
        UserRepository $userRepository
    ): Response {
        $session = $request->getSession();

        // Récupérer les informations d'authentification
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        // Récupérer les informations temporaires d'inscription
        $generatedPassword = $session->get('generated_password');
        $registeredEmail = $session->get('registered_email');

        // Ne pas afficher automatiquement l'ancien e-mail
        $email = $error
            ? $lastUsername
            : $request->request->getString('_username');

        // Rechercher l'utilisateur uniquement si un e-mail est disponible
        $user = $email !== ''
            ? $userRepository->findOneBy(['email' => $email])
            : null;

        // Vérifier si le compte est bloqué
        $accountBlocked = $user instanceof User
            && $user->isBlocked();

        // Récupérer le nombre de tentatives échouées
        $failedAttempts = $user instanceof User
            ? ($user->getFailedAttempts() ?? 0)
            : 0;

        // Supprimer les informations temporaires de la session
        $session->remove('generated_password');
        $session->remove('registered_email');

        return $this->render('security/login.html.twig', [
            'last_username' => '',
            'error' => $error,
            'generatedPassword' => $generatedPassword,
            'registeredEmail' => $registeredEmail,
            'accountBlocked' => $accountBlocked,
            'failedAttempts' => $failedAttempts,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException(
            'This method is intercepted by the logout key on your firewall.'
        );
    }
}