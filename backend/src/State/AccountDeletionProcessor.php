<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\AccountDeletionInput;
use App\Entity\Conversation;
use App\Entity\Order;
use App\Entity\Role;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Erases the personal data of the current customer.
 *
 * Past orders stay for the accounts, without name nor street. Conversations are removed, because
 * people can write anything personal in a message.
 *
 * @implements ProcessorInterface<AccountDeletionInput, null>
 */
final readonly class AccountDeletionProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentUser $currentUser,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $user = $this->currentUser->get();
        if (Role::ADMIN === $user->getRole()->getCode()) {
            // Otherwise the shop could end up without anyone to manage it.
            throw new ConflictHttpException('Un compte administrateur ne peut pas être supprimé ici.');
        }

        $orders = $this->entityManager->getRepository(Order::class)->findBy(['user' => $user]);
        foreach ($orders as $order) {
            if (!$order->isClosed()) {
                throw new ConflictHttpException('Une commande est en cours. Vous pourrez supprimer votre compte après sa livraison.');
            }
            $order->anonymize();
        }
        foreach ($this->entityManager->getRepository(Conversation::class)->findBy(['user' => $user]) as $conversation) {
            $this->entityManager->remove($conversation);
        }
        $user->anonymize();
        $this->entityManager->flush();

        return null;
    }
}
