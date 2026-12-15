<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\CareTip;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Care tip form of the back office.
 */
final class CareTipInput
{
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 80)]
    public string $title = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 2000)]
    public string $content = '';

    #[Assert\Choice(choices: CareTip::ICONS, message: 'Cette icône n’existe pas.')]
    public string $icon = 'leaf';

    #[Assert\Range(min: 0, max: 1000)]
    public int $position = 0;
}
