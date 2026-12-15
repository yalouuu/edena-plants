<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Progress of a customer order.
 *
 * Rows are created by the migrations: they are reference data, not user content.
 */
#[ORM\Entity]
#[ORM\Table(name: 'order_status')]
class OrderStatus
{
    public const string PENDING = 'pending';
    public const string CONFIRMED = 'confirmed';
    public const string PREPARING = 'preparing';
    public const string SHIPPED = 'shipped';
    public const string DELIVERED = 'delivered';
    public const string CANCELLED = 'cancelled';
    public const array CODES = [self::PENDING, self::CONFIRMED, self::PREPARING, self::SHIPPED, self::DELIVERED, self::CANCELLED];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param string $code  stable identifier used by the application
     * @param string $label French text shown to the user
     */
    public function __construct(
        #[ORM\Column(length: 30, unique: true)]
        private string $code,
        #[ORM\Column(length: 50)]
        private string $label,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['order:read'])]
    public function getCode(): string
    {
        return $this->code;
    }

    #[Groups(['order:read'])]
    public function getLabel(): string
    {
        return $this->label;
    }
}
