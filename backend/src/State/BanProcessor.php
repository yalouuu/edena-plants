<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Role;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Bans a customer (POST) or lifts the ban (DELETE). The session of a banned customer ends at once.
 *
 * @implements ProcessorInterface<User, User>
 */
final readonly class BanProcessor implements ProcessorInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): User
    {
        if ($operation instanceof Delete) {
            $data->unban();
        } elseif (Role::ADMIN === $data->getRole()->getCode()) {
            throw new ConflictHttpException('Un administrateur ne peut pas être banni.');
        } else {
            $data->ban();
        }
        $this->entityManager->flush();

        return $data;
    }
}
