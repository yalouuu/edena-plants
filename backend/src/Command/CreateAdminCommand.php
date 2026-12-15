<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Role;
use App\Entity\User;
use App\Validator\StrongPassword;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Creates the first administrator. No web page can do it, which keeps the role out of reach.
 */
#[AsCommand('app:create-admin', 'Create an administrator account')]
final readonly class CreateAdminCommand
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * The password is asked interactively so it never appears in the shell history.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Email used to log in')] string $email,
        #[Argument('First name')] string $firstName,
        #[Argument('Last name')] string $lastName,
    ): int {
        $password = $io->askHidden('Password');
        $password = is_string($password) ? $password : '';
        $role = $this->entityManager->getRepository(Role::class)->findOneBy(['code' => Role::ADMIN]);
        $email = mb_strtolower($email);

        if (null === $role || '' === $email) {
            $io->error('Run the migrations first and provide an email.');

            return Command::FAILURE;
        }

        $user = new User($email, $firstName, $lastName, $role);
        $violations = $this->validator->validate($user);
        $violations->addAll($this->validator->validate($password, new StrongPassword()));
        if (count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error((string) $violation->getMessage());
            }

            return Command::INVALID;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $io->success(sprintf('Administrator %s created.', $email));

        return Command::SUCCESS;
    }
}
