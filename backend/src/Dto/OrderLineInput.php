<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * One line of the cart.
 */
final class OrderLineInput
{
    #[Assert\Positive]
    public int $plantId = 0;

    #[Assert\Range(min: 1, max: 99)]
    public int $quantity = 0;

    /** Used to find the same plant twice in an order. */
    public static function plantOf(mixed $line): mixed
    {
        return $line instanceof self ? $line->plantId : $line;
    }
}
