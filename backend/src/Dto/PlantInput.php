<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\PlantStatus;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Plant form of the back office.
 */
final class PlantInput
{
    #[Assert\Positive(message: 'Choisissez une variété.')]
    public int $varietyId = 0;

    #[Assert\Choice(choices: PlantStatus::CODES, message: 'Ce statut n’existe pas.')]
    public string $status = PlantStatus::ACCLIMATING;

    /** Sent as text, because a number in JSON is a float and floats are not exact. */
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Regex('/^\d{1,6}(\.\d{1,2})?$/', message: 'Le prix doit être un montant positif avec deux décimales au plus.')]
    public string $price = '';

    #[Assert\Range(min: 1, max: 500)]
    public int $sizeCm = 0;

    #[Assert\Range(min: 0, max: 100000)]
    public int $stock = 0;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    public string $summary = '';
}
