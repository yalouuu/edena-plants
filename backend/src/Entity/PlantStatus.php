<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Sales status of a plant.
 *
 * Rows are created by the migrations: they are reference data, not user content.
 */
#[ORM\Entity]
#[ORM\Table(name: 'plant_status')]
class PlantStatus
{
    public const string AVAILABLE = 'available';
    public const string PRE_ORDER = 'pre_order';
    public const string ACCLIMATING = 'acclimating';
    public const string ARCHIVED = 'archived';
    public const array CODES = [self::AVAILABLE, self::PRE_ORDER, self::ACCLIMATING, self::ARCHIVED];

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

    #[Groups(['plant:read'])]
    public function getCode(): string
    {
        return $this->code;
    }

    #[Groups(['plant:read'])]
    public function getLabel(): string
    {
        return $this->label;
    }
}
