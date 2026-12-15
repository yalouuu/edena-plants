<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Dto\ContactInput;
use App\Dto\MessageInput;
use App\State\ContactProcessor;
use App\State\ConversationReplyProcessor;
use App\State\MarkAsReadProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Discussion between a customer, or a visitor, and the shop.
 */
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/contact',
            status: 204,
            input: ContactInput::class,
            output: false,
            processor: ContactProcessor::class,
        ),
        new GetCollection(uriTemplate: '/me/conversations', security: "is_granted('ROLE_CUSTOMER')"),
        new Get(
            uriTemplate: '/me/conversations/{id}',
            normalizationContext: ['groups' => ['conversation:read', 'conversation:item']],
            security: "is_granted('ROLE_CUSTOMER')",
        ),
        new Post(
            uriTemplate: '/me/conversations/{id}/messages',
            normalizationContext: ['groups' => ['conversation:read', 'conversation:item']],
            security: "is_granted('ROLE_CUSTOMER')",
            input: MessageInput::class,
            // The conversation must exist, and belong to the customer, before an answer is added.
            read: true,
            throwOnNotFound: true,
            processor: ConversationReplyProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['conversation:read']],
    order: ['id' => 'DESC'],
)]
// Back office: the conversations of everyone, visitors included.
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/admin/conversations', normalizationContext: ['groups' => ['conversation:read', 'conversation:admin']]),
        new Get(uriTemplate: '/admin/conversations/{id}'),
        new Post(
            uriTemplate: '/admin/conversations/{id}/messages',
            input: MessageInput::class,
            read: true,
            throwOnNotFound: true,
            processor: ConversationReplyProcessor::class,
        ),
        new Post(
            uriTemplate: '/admin/conversations/{id}/read',
            status: 200,
            read: true,
            deserialize: false,
            throwOnNotFound: true,
            processor: MarkAsReadProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['conversation:read', 'conversation:item', 'conversation:admin']],
    order: ['id' => 'DESC'],
    security: "is_granted('ROLE_ADMIN')",
)]
#[ORM\Entity]
#[ORM\Table(name: 'conversation')]
class Conversation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Message> */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'conversation', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $messages;

    /** @param User|null $user empty when a visitor uses the contact form without an account */
    public function __construct(
        #[ORM\Column(length: 120)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 120)]
        private string $subject,
        #[ORM\Column(length: 101)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 101)]
        private string $contactName,
        #[ORM\Column(length: 180)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        private string $contactEmail,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(onDelete: 'SET NULL')]
        private ?User $user = null,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->messages = new ArrayCollection();
    }

    #[Groups(['conversation:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['conversation:read'])]
    public function getSubject(): string
    {
        return $this->subject;
    }

    #[Groups(['conversation:admin'])]
    public function getContactName(): string
    {
        return $this->contactName;
    }

    #[Groups(['conversation:admin'])]
    public function getContactEmail(): string
    {
        return $this->contactEmail;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    #[Groups(['conversation:read'])]
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** A visitor without an account can only be answered by email. */
    #[Groups(['conversation:admin'])]
    #[SerializedName('hasAccount')]
    public function hasAccount(): bool
    {
        return null !== $this->user;
    }

    /** Messages of the customer that the shop has not read yet. */
    #[Groups(['conversation:admin'])]
    public function getUnreadCount(): int
    {
        return $this->messages->filter(static fn (Message $message): bool => !$message->isFromShop() && null === $message->getReadAt())->count();
    }

    /** @return Collection<int, Message> */
    #[Groups(['conversation:item'])]
    public function getMessages(): Collection
    {
        return $this->messages;
    }
}
