<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use App\State\DeletionProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Picture of a plant. The first position is the cover shown in the catalogue.
 */
#[ApiResource(operations: [
    new Delete(uriTemplate: '/admin/photos/{id}', security: "is_granted('ROLE_ADMIN')", processor: DeletionProcessor::class),
])]
#[ORM\Entity]
#[ORM\Table(name: 'plant_photo')]
class PlantPhoto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @param string $path    public path of the file
     * @param string $altText description read by screen readers
     */
    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'photos')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Plant $plant,
        #[ORM\Column(length: 255)]
        #[Assert\NotBlank(normalizer: 'trim')]
        private string $path,
        #[ORM\Column(length: 150)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 150)]
        private string $altText,
        #[ORM\Column(type: Types::SMALLINT)]
        #[Assert\PositiveOrZero]
        private int $position = 0,
    ) {
        $plant->getPhotos()->add($this);
    }

    #[Groups(['plant:read', 'order:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPlant(): Plant
    {
        return $this->plant;
    }

    #[Groups(['plant:read', 'order:read'])]
    public function getPath(): string
    {
        return $this->path;
    }

    #[Groups(['plant:read', 'order:read'])]
    public function getAltText(): string
    {
        return $this->altText;
    }

    public function getPosition(): int
    {
        return $this->position;
    }
}
