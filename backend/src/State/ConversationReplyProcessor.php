<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\BackOffice;
use App\Dto\MessageInput;
use App\Entity\Conversation;
use App\Entity\Message;
use App\Service\SubmissionLimiter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Adds an answer to a conversation, from the customer or from the shop.
 *
 * @implements ProcessorInterface<MessageInput, Conversation>
 */
final readonly class ConversationReplyProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentUser $currentUser,
        private SubmissionLimiter $submissionLimiter,
        #[Target('reply.limiter')]
        private RateLimiterFactoryInterface $replyLimiter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Conversation
    {
        $isFromShop = BackOffice::contains($operation);
        if (!$isFromShop) {
            $this->submissionLimiter->check($this->replyLimiter, (string) $this->currentUser->get()->getId());
        }

        // Read by API Platform before this step, and limited to the owner by OwnedByUserExtension.
        $conversation = $context['read_data'] ?? null;
        \assert($conversation instanceof Conversation);
        $this->entityManager->persist(new Message($conversation, $data->content, $isFromShop));
        $this->entityManager->flush();

        return $conversation;
    }
}
