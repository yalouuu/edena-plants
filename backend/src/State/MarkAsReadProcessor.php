<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Conversation;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Marks the messages of a customer as read by the shop.
 *
 * @implements ProcessorInterface<Conversation, Conversation>
 */
final readonly class MarkAsReadProcessor implements ProcessorInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Conversation
    {
        foreach ($data->getMessages() as $message) {
            if (!$message->isFromShop()) {
                $message->markAsRead();
            }
        }
        $this->entityManager->flush();

        return $data;
    }
}
