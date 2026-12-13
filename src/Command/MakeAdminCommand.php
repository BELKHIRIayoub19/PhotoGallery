<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:make-admin',
    description: 'Promote an existing user to administrator'
)]
class MakeAdminCommand extends Command
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'email',
            InputArgument::REQUIRED,
            'Email of the existing user'
        );
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $email = trim((string) $input->getArgument('email'));

        $user = $this->userRepository->findOneBy([
            'email' => $email
        ]);

        if (!$user) {
            $io->error('Utilisateur introuvable : ' . $email);

            return Command::FAILURE;
        }

        $user->setRoles(['ROLE_ADMIN']);

        $this->entityManager->flush();

        $io->success(
            $email . ' est maintenant administrateur.'
        );

        return Command::SUCCESS;
    }
}