<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Dto\CareTipInput;
use App\State\CareTipProcessor;
use App\State\DeletionProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Advice given to customers when they receive a plant.
 */
#[ApiResource(
    operations: [new GetCollection()],
    order: ['position' => 'ASC'],
    paginationEnabled: false,
)]
#[ApiResource(
    operations: [
        new Post(uriTemplate: '/admin/care_tips', input: CareTipInput::class, processor: CareTipProcessor::class),
        new Put(uriTemplate: '/admin/care_tips/{id}', input: CareTipInput::class, processor: CareTipProcessor::class),
        new Delete(uriTemplate: '/admin/care_tips/{id}', processor: DeletionProcessor::class),
    ],
    security: "is_granted('ROLE_ADMIN')",
)]
#[ORM\Entity]
#[ORM\Table(name: 'care_tip')]
class CareTip
{
    /** Icons available in the front end. */
    public const array ICONS = ['package', 'droplet', 'waves', 'sun', 'leaf', 'thermometer'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 80)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 80)]
        private string $title,
        #[ORM\Column(type: Types::TEXT)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 2000)]
        private string $content,
        #[ORM\Column(length: 30)]
        #[Assert\Choice(choices: self::ICONS)]
        private string $icon = 'leaf',
        #[ORM\Column(type: Types::SMALLINT)]
        #[Assert\Range(min: 0, max: 1000)]
        private int $position = 0,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): void
    {
        $this->content = $content;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): void
    {
        $this->icon = $icon;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }
}
