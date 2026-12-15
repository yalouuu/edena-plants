<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Single message of a conversation.
 */
#[ORM\Entity]
#[ORM\Table(name: 'message')]
class Message
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $readAt = null;

    /** @param bool $fromShop true when an administrator wrote the message */
    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'messages')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Conversation $conversation,
        #[ORM\Column(type: Types::TEXT)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 5000)]
        private string $content,
        #[ORM\Column]
        private bool $fromShop = false,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $conversation->getMessages()->add($this);
    }

    #[Groups(['conversation:item'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getConversation(): Conversation
    {
        return $this->conversation;
    }

    #[Groups(['conversation:item'])]
    public function getContent(): string
    {
        return $this->content;
    }

    #[Groups(['conversation:item'])]
    public function isFromShop(): bool
    {
        return $this->fromShop;
    }

    #[Groups(['conversation:item'])]
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getReadAt(): ?\DateTimeImmutable
    {
        return $this->readAt;
    }

    public function markAsRead(): void
    {
        $this->readAt ??= new \DateTimeImmutable();
    }
}
