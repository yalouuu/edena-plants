<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Dto\VarietyInput;
use App\State\DeletionProcessor;
use App\State\VarietyProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Cultivar of a species, for example "Monstera Bulbasaur".
 */
#[ApiResource(
    operations: [new GetCollection()],
    normalizationContext: ['groups' => ['variety:read']],
    order: ['name' => 'ASC'],
    paginationEnabled: false,
)]
// Back office, with the description.
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/admin/varieties', paginationEnabled: false),
        new Post(uriTemplate: '/admin/varieties', input: VarietyInput::class, processor: VarietyProcessor::class),
        new Put(uriTemplate: '/admin/varieties/{id}', input: VarietyInput::class, processor: VarietyProcessor::class),
        new Delete(uriTemplate: '/admin/varieties/{id}', processor: DeletionProcessor::class),
    ],
    normalizationContext: ['groups' => ['variety:read', 'variety:admin']],
    order: ['name' => 'ASC'],
    security: "is_granted('ROLE_ADMIN')",
)]
#[UniqueEntity('name', message: 'Cette variété existe déjà.')]
#[ORM\Entity]
#[ORM\Table(name: 'variety')]
class Variety
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 80, unique: true)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 80)]
        private string $name,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        #[Assert\NotNull]
        private Species $species,
        #[ORM\Column(type: Types::TEXT)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 5000)]
        private string $description,
    ) {
    }

    #[Groups(['variety:read', 'plant:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['variety:read', 'plant:read', 'order:read'])]
    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    #[Groups(['variety:read', 'plant:read'])]
    public function getSpecies(): Species
    {
        return $this->species;
    }

    public function setSpecies(Species $species): void
    {
        $this->species = $species;
    }

    #[Groups(['plant:item', 'variety:admin'])]
    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }
}
