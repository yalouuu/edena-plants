<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Botanical group used as the first catalogue filter, for example "Monstera".
 */
#[ApiResource(
    operations: [new GetCollection()],
    normalizationContext: ['groups' => ['species:read']],
    order: ['name' => 'ASC'],
    paginationEnabled: false,
)]
#[ORM\Entity]
#[ORM\Table(name: 'species')]
class Species
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 50, unique: true)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 50)]
        private string $name,
    ) {
    }

    #[Groups(['species:read', 'variety:read', 'plant:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['species:read', 'variety:read', 'plant:read'])]
    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }
}
