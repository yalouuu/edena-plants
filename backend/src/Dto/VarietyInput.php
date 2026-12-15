<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Variety form of the back office. An unknown species is created at the same time.
 */
final class VarietyInput
{
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 80)]
    public string $name = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 80)]
    public string $species = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 5000)]
    public string $description = '';
}
