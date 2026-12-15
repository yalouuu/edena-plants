<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\ContactInput;
use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\User;
use App\Service\SubmissionLimiter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Opens a conversation from the contact form.
 *
 * @implements ProcessorInterface<ContactInput, null>
 */
final readonly class ContactProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private SubmissionLimiter $submissionLimiter,
        #[Target('contact.limiter')]
        private RateLimiterFactoryInterface $contactLimiter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->submissionLimiter->check($this->contactLimiter);
        if ('' !== $data->website) {
            // The robot gets the normal answer, so it does not learn that it was detected.
            return null;
        }

        $user = $this->security->getUser();
        $user = $user instanceof User ? $user : null;
        // A customer cannot write under another name.
        $conversation = new Conversation(
            $data->subject,
            null === $user ? $data->name : $user->getFirstName().' '.$user->getLastName(),
            $user?->getEmail() ?? $data->email,
            $user,
        );
        new Message($conversation, $data->message);
        $this->entityManager->persist($conversation);
        $this->entityManager->flush();

        return null;
    }
}
