<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Dto\AddressInput;
use App\State\AddressProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Delivery address saved by a customer.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/me/addresses', paginationEnabled: false),
        new Post(uriTemplate: '/me/addresses', input: AddressInput::class, processor: AddressProcessor::class),
        new Get(uriTemplate: '/me/addresses/{id}'),
        new Put(uriTemplate: '/me/addresses/{id}', input: AddressInput::class, processor: AddressProcessor::class),
        new Delete(uriTemplate: '/me/addresses/{id}'),
    ],
    normalizationContext: ['groups' => ['address:read']],
    order: ['id' => 'ASC'],
    security: "is_granted('ROLE_CUSTOMER')",
)]
#[ORM\Entity]
#[ORM\Table(name: 'address')]
class Address
{
    /** Countries the shop delivers to (ISO 3166-1 alpha-2). */
    public const array DELIVERY_COUNTRIES = ['FR', 'BE', 'LU'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @param string $country ISO 3166-1 alpha-2 code */
    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'addresses')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\Column(length: 100)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(min: 3, max: 100)]
        private string $street,
        #[ORM\Column(length: 10)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 10)]
        private string $postalCode,
        #[ORM\Column(length: 50)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 50)]
        private string $city,
        #[ORM\Column(length: 2, options: ['fixed' => true])]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Country]
        private string $country = 'FR',
    ) {
    }

    #[Groups(['address:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    #[Groups(['address:read'])]
    public function getStreet(): string
    {
        return $this->street;
    }

    public function setStreet(string $street): void
    {
        $this->street = $street;
    }

    #[Groups(['address:read'])]
    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function setPostalCode(string $postalCode): void
    {
        $this->postalCode = $postalCode;
    }

    #[Groups(['address:read'])]
    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): void
    {
        $this->city = $city;
    }

    #[Groups(['address:read'])]
    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): void
    {
        $this->country = $country;
    }
}
