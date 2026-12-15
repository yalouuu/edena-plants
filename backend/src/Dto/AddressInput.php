<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Address;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Address form. The owner is not part of it: it is always the person who sends the request.
 */
final class AddressInput
{
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(min: 3, max: 100)]
    public string $street = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Regex('/^\d{4,5}$/', message: 'Le code postal doit contenir 4 ou 5 chiffres.')]
    public string $postalCode = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 50)]
    public string $city = '';

    #[Assert\Choice(choices: Address::DELIVERY_COUNTRIES, message: 'Nous ne livrons pas encore dans ce pays.')]
    public string $country = 'FR';
}
