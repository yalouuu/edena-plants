<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Order line: which plant, how many units, and the price paid for each of them.
 */
#[ORM\Entity]
#[ORM\Table(name: 'order_item')]
class OrderItem
{
    /** @var numeric-string */
    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $unitPrice;

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(inversedBy: 'items')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Order $order,
        #[ORM\Id]
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        private Plant $plant,
        #[ORM\Column(type: Types::SMALLINT)]
        private int $quantity,
    ) {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('An order line needs at least one unit.');
        }

        $this->unitPrice = $plant->getPrice();
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    #[Groups(['order:read'])]
    public function getPlant(): Plant
    {
        return $this->plant;
    }

    #[Groups(['order:read'])]
    public function getQuantity(): int
    {
        return $this->quantity;
    }

    /** @return numeric-string */
    #[Groups(['order:read'])]
    public function getUnitPrice(): string
    {
        return $this->unitPrice;
    }
}
