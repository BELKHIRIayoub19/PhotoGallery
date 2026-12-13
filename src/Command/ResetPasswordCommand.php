<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:reset-password',
    description: 'Reset the password of an existing user'
)]
class ResetPasswordCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED);
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $email = trim((string) $input->getArgument('email'));
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            $io->error('Utilisateur introuvable.');
            return Command::FAILURE;
        }

        $question = new Question('Nouveau mot de passe : ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);

        $password = $io->askQuestion($question);

        if (!is_string($password) || strlen($password) < 8) {
            $io->error('Le mot de passe doit contenir au moins 8 caractères.');
            return Command::FAILURE;
        }

        $confirmQuestion = new Question('Confirmer le mot de passe : ');
        $confirmQuestion->setHidden(true);
        $confirmQuestion->setHiddenFallback(false);

        $confirmation = $io->askQuestion($confirmQuestion);

        if ($password !== $confirmation) {
            $io->error('Les mots de passe ne correspondent pas.');
            return Command::FAILURE;
        }

        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $password)
        );

        $this->entityManager->flush();

        $io->success('Mot de passe modifié avec succès.');

        return Command::SUCCESS;
    }
}