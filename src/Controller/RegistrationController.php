<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/registration', name: 'app_registration')]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = new User();

        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        $session = $request->getSession();

        if (!$session->has('captcha_num1')) {
            $num1 = random_int(1, 9);
            $num2 = random_int(1, 9);

            $session->set('captcha_num1', $num1);
            $session->set('captcha_num2', $num2);
            $session->set('captcha_result', $num1 + $num2);
        }

        if ($form->isSubmitted() && $form->isValid()) {

            $captcha = $form->get('captcha')->getData();

            if ((int) $captcha !== (int) $session->get('captcha_result')) {
                $form->get('captcha')->addError(
                    new FormError('Le résultat du CAPTCHA est incorrect.')
                );
            } else {

                $existingUser = $entityManager
                    ->getRepository(User::class)
                    ->findOneBy([
                        'email' => $user->getEmail(),
                    ]);

                if ($existingUser) {
                    $form->get('email')->addError(
                        new FormError('Cette adresse e-mail est déjà utilisée.')
                    );
                } else {

                    $generatedPassword = bin2hex(random_bytes(4));

                    $user->setRoles(['ROLE_USER']);
                    $user->setBlocked(false);
                    $user->setFailedAttempts(0);

                    $hashedPassword = $passwordHasher->hashPassword(
                        $user,
                        $generatedPassword
                    );

                    $user->setPassword($hashedPassword);

                    $entityManager->persist($user);
                    $entityManager->flush();

                    $session->set('generated_password', $generatedPassword);
                    $session->set('registered_email', $user->getEmail());

                    $session->remove('captcha_num1');
                    $session->remove('captcha_num2');
                    $session->remove('captcha_result');

                    $this->addFlash(
                        'success',
                        'Votre compte a été créé avec succès.'
                    );

                    return $this->redirectToRoute('app_login');
                }
            }
        }

        return $this->render('registration/index.html.twig', [
            'registrationForm' => $form->createView(),
            'captcha_num1' => $session->get('captcha_num1'),
            'captcha_num2' => $session->get('captcha_num2'),
        ]);
    }
}