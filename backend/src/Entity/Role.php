<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Permission level of a user account.
 *
 * Rows are created by the migrations: they are reference data, not user content.
 */
#[ORM\Entity]
#[ORM\Table(name: 'role')]
class Role
{
    public const string CUSTOMER = 'ROLE_CUSTOMER';
    public const string ADMIN = 'ROLE_ADMIN';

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

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLabel(): string
    {
        return $this->label;
    }
}
