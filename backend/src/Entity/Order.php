<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\OrderInput;
use App\Dto\OrderStatusInput;
use App\State\OrderStatusProcessor;
use App\State\PlaceOrderProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Customer order.
 *
 * The delivery address and the amounts are copied when the order is placed: editing an address
 * or a price later must never change a past order.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/me/orders'),
        new Post(uriTemplate: '/me/orders', input: OrderInput::class, processor: PlaceOrderProcessor::class),
        new Get(uriTemplate: '/me/orders/{reference}'),
    ],
    normalizationContext: ['groups' => ['order:read']],
    order: ['createdAt' => 'DESC', 'id' => 'DESC'],
    security: "is_granted('ROLE_CUSTOMER')",
)]
// Back office: the orders of every customer.
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/admin/orders',
            parameters: [
                'status' => new QueryParameter(filter: new ExactFilter(), property: 'status.code'),
                'search' => new QueryParameter(filter: new PartialSearchFilter(), property: 'reference'),
            ],
        ),
        new Get(uriTemplate: '/admin/orders/{reference}'),
        new Put(uriTemplate: '/admin/orders/{reference}/status', input: OrderStatusInput::class, processor: OrderStatusProcessor::class),
    ],
    normalizationContext: ['groups' => ['order:read', 'order:admin']],
    order: ['createdAt' => 'DESC', 'id' => 'DESC'],
    security: "is_granted('ROLE_ADMIN')",
)]
#[ORM\Entity]
#[ORM\Table(name: 'customer_order')]
#[ORM\Index(name: 'idx_order_created_at', columns: ['created_at'])]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[ApiProperty(identifier: false)]
    private ?int $id = null;

    /** Public number given to the customer. It does not reveal how many orders exist. */
    #[ORM\Column(length: 20, unique: true)]
    #[ApiProperty(identifier: true)]
    private string $reference;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var numeric-string */
    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $total = '0.00';

    /** Identifier given by the payment provider, once the order is paid. */
    #[ORM\Column(length: 100, unique: true, nullable: true)]
    private ?string $paymentId = null;

    #[ORM\Column(length: 101)]
    private string $shippingName;

    #[ORM\Column(length: 100)]
    private string $shippingStreet;

    #[ORM\Column(length: 10)]
    private string $shippingPostalCode;

    #[ORM\Column(length: 50)]
    private string $shippingCity;

    #[ORM\Column(length: 2, options: ['fixed' => true])]
    private string $shippingCountry;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $items;

    /** @param numeric-string $shippingCost amount in euros */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        private User $user,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        private OrderStatus $status,
        Address $address,
        #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
        private string $shippingCost = '0.00',
    ) {
        $this->reference = 'EP-'.strtoupper(bin2hex(random_bytes(5)));
        $this->createdAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
        $this->total = $shippingCost;
        $this->shippingName = $user->getFirstName().' '.$user->getLastName();
        $this->shippingStreet = $address->getStreet();
        $this->shippingPostalCode = $address->getPostalCode();
        $this->shippingCity = $address->getCity();
        $this->shippingCountry = $address->getCountry();
    }

    /**
     * Adds a plant at its current price and updates the total.
     */
    public function addItem(Plant $plant, int $quantity): void
    {
        $item = new OrderItem($this, $plant, $quantity);
        $this->items->add($item);
        // Amounts are added in cents: binary floats cannot represent every price exactly.
        $cents = self::toCents($this->total) + self::toCents($item->getUnitPrice()) * $quantity;
        $this->total = number_format($cents / 100, 2, '.', '');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['order:read'])]
    public function getReference(): string
    {
        return $this->reference;
    }

    #[Groups(['order:read'])]
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    #[Groups(['order:admin'])]
    public function getUser(): User
    {
        return $this->user;
    }

    #[Groups(['order:read'])]
    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function setStatus(OrderStatus $status): void
    {
        $this->status = $status;
    }

    /** A closed order will not change any more: nothing is left to deliver. */
    public function isClosed(): bool
    {
        return in_array($this->status->getCode(), [OrderStatus::DELIVERED, OrderStatus::CANCELLED], true);
    }

    /** Removes what identifies the customer. The town stays, for the statistics. */
    public function anonymize(): void
    {
        $this->shippingName = 'Compte supprimé';
        $this->shippingStreet = 'Adresse supprimée';
    }

    /** @return numeric-string */
    #[Groups(['order:read'])]
    public function getShippingCost(): string
    {
        return $this->shippingCost;
    }

    /** @return numeric-string */
    #[Groups(['order:read'])]
    public function getTotal(): string
    {
        return $this->total;
    }

    public function getPaymentId(): ?string
    {
        return $this->paymentId;
    }

    public function setPaymentId(?string $paymentId): void
    {
        $this->paymentId = $paymentId;
    }

    #[Groups(['order:read'])]
    public function getShippingName(): string
    {
        return $this->shippingName;
    }

    #[Groups(['order:read'])]
    public function getShippingStreet(): string
    {
        return $this->shippingStreet;
    }

    #[Groups(['order:read'])]
    public function getShippingPostalCode(): string
    {
        return $this->shippingPostalCode;
    }

    #[Groups(['order:read'])]
    public function getShippingCity(): string
    {
        return $this->shippingCity;
    }

    #[Groups(['order:read'])]
    public function getShippingCountry(): string
    {
        return $this->shippingCountry;
    }

    /** @return Collection<int, OrderItem> */
    #[Groups(['order:read'])]
    public function getItems(): Collection
    {
        return $this->items;
    }

    /** @param numeric-string $amount */
    private static function toCents(string $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
