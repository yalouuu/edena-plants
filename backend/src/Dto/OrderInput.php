<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * What the customer sends to place an order: no price, no total, no name.
 */
final class OrderInput
{
    #[Assert\Positive(message: 'Choisissez une adresse de livraison.')]
    public int $addressId = 0;

    /** @var list<OrderLineInput> */
    #[Assert\Valid]
    #[Assert\Count(min: 1, max: 50, minMessage: 'Votre panier est vide.')]
    #[Assert\Unique(normalizer: [OrderLineInput::class, 'plantOf'], message: 'Une plante apparaît plusieurs fois.')]
    public array $items = [];
}
