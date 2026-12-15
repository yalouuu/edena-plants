<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Delivery address saved by a customer.
 */
#[ORM\Entity]
#[ORM\Table(name: 'address')]
class Address
{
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
        #[Assert\NotBlank]
        #[Assert\Length(min: 3, max: 100)]
        private string $street,
        #[ORM\Column(length: 10)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 10)]
        private string $postalCode,
        #[ORM\Column(length: 50)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 50)]
        private string $city,
        #[ORM\Column(length: 2, options: ['fixed' => true])]
        #[Assert\NotBlank]
        #[Assert\Country]
        private string $country = 'FR',
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function setStreet(string $street): void
    {
        $this->street = $street;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function setPostalCode(string $postalCode): void
    {
        $this->postalCode = $postalCode;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): void
    {
        $this->city = $city;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): void
    {
        $this->country = $country;
    }
}
