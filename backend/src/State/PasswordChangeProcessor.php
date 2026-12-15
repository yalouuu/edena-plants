<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\PasswordChangeInput;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Saves a new password. The current one is already checked by the validation.
 *
 * @implements ProcessorInterface<PasswordChangeInput, null>
 */
final readonly class PasswordChangeProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private CurrentUser $currentUser,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $user = $this->currentUser->get();
        $user->setPassword($this->passwordHasher->hashPassword($user, $data->newPassword));
        $this->entityManager->flush();

        return null;
    }
}
