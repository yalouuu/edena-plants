<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\PlantInput;
use App\State\DeletionProcessor;
use App\State\PhotoUploadProcessor;
use App\State\PlantProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Product sold by the shop: a variety, in a given size, with its own price and stock.
 */
#[ApiResource(
    operations: [
        new Get(normalizationContext: ['groups' => ['plant:read', 'plant:item']]),
        new GetCollection(parameters: [
            // Used by the cart: ?id[]=1&id[]=2
            'id' => new QueryParameter(filter: new ExactFilter(), property: 'id'),
            'status' => new QueryParameter(filter: new ExactFilter(), property: 'status.code'),
            'species' => new QueryParameter(filter: new ExactFilter(), property: 'variety.species.id'),
            'variety' => new QueryParameter(filter: new ExactFilter(), property: 'variety.id'),
            'search' => new QueryParameter(filter: new PartialSearchFilter(), property: 'variety.name'),
            'order[price]' => new QueryParameter(filter: new SortFilter(), property: 'price'),
            'order[name]' => new QueryParameter(filter: new SortFilter(), property: 'variety.name'),
            'order[createdAt]' => new QueryParameter(filter: new SortFilter(), property: 'createdAt'),
        ]),
    ],
    normalizationContext: ['groups' => ['plant:read']],
)]
// Back office: the same plants, whatever their status.
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/admin/plants',
            parameters: [
                'status' => new QueryParameter(filter: new ExactFilter(), property: 'status.code'),
                'search' => new QueryParameter(filter: new PartialSearchFilter(), property: 'variety.name'),
            ],
        ),
        new Get(uriTemplate: '/admin/plants/{id}'),
        new Post(uriTemplate: '/admin/plants', input: PlantInput::class, processor: PlantProcessor::class),
        new Put(uriTemplate: '/admin/plants/{id}', input: PlantInput::class, processor: PlantProcessor::class),
        new Delete(uriTemplate: '/admin/plants/{id}', processor: DeletionProcessor::class),
        new Post(
            uriTemplate: '/admin/plants/{id}/photos',
            inputFormats: ['multipart' => ['multipart/form-data']],
            read: true,
            deserialize: false,
            throwOnNotFound: true,
            processor: PhotoUploadProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['plant:read']],
    order: ['id' => 'DESC'],
    security: "is_granted('ROLE_ADMIN')",
)]
#[ORM\Entity]
#[ORM\Table(name: 'plant')]
class Plant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, PlantPhoto> */
    #[ORM\OneToMany(targetEntity: PlantPhoto::class, mappedBy: 'plant', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $photos;

    /**
     * @param numeric-string $price  amount in euros, taxes included
     * @param int            $sizeCm height of the plant in centimetres
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        #[Assert\NotNull]
        private Variety $variety,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        #[Assert\NotNull]
        private PlantStatus $status,
        #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Regex('/^\d{1,6}(\.\d{1,2})?$/', message: 'Le prix doit être un montant positif avec deux décimales au plus.')]
        private string $price,
        #[ORM\Column(type: Types::SMALLINT)]
        #[Assert\Range(min: 1, max: 500)]
        private int $sizeCm,
        #[ORM\Column]
        #[Assert\Range(min: 0, max: 100000)]
        private int $stock,
        #[ORM\Column(length: 255)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        private string $summary,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->photos = new ArrayCollection();
    }

    #[Groups(['plant:read', 'order:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['plant:read', 'order:read'])]
    public function getVariety(): Variety
    {
        return $this->variety;
    }

    public function setVariety(Variety $variety): void
    {
        $this->variety = $variety;
    }

    #[Groups(['plant:read'])]
    public function getStatus(): PlantStatus
    {
        return $this->status;
    }

    public function setStatus(PlantStatus $status): void
    {
        $this->status = $status;
    }

    /** @return numeric-string */
    #[Groups(['plant:read'])]
    public function getPrice(): string
    {
        return $this->price;
    }

    /** @param numeric-string $price */
    public function setPrice(string $price): void
    {
        $this->price = $price;
    }

    #[Groups(['plant:read', 'order:read'])]
    public function getSizeCm(): int
    {
        return $this->sizeCm;
    }

    public function setSizeCm(int $sizeCm): void
    {
        $this->sizeCm = $sizeCm;
    }

    #[Groups(['plant:read'])]
    public function getStock(): int
    {
        return $this->stock;
    }

    public function setStock(int $stock): void
    {
        $this->stock = $stock;
    }

    #[Groups(['plant:read'])]
    public function getSummary(): string
    {
        return $this->summary;
    }

    public function setSummary(string $summary): void
    {
        $this->summary = $summary;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, PlantPhoto> */
    #[Groups(['plant:read', 'order:read'])]
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    /**
     * Tells whether a customer can order the requested quantity right now.
     */
    public function canBeOrdered(int $quantity): bool
    {
        return $quantity > 0
            && $quantity <= $this->stock
            && in_array($this->status->getCode(), [PlantStatus::AVAILABLE, PlantStatus::PRE_ORDER], true);
    }

    /**
     * Reserves units for an order.
     *
     * @throws \DomainException when the stock is too low
     */
    public function removeFromStock(int $quantity): void
    {
        if (!$this->canBeOrdered($quantity)) {
            throw new \DomainException(sprintf('Not enough stock for plant %d.', $this->id ?? 0));
        }

        $this->stock -= $quantity;
    }

    /**
     * Puts units back on sale, for example after a cancelled order.
     */
    public function returnToStock(int $quantity): void
    {
        $this->stock += max(0, $quantity);
    }
}
