<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Delivery cost of an order. The front end shows the same amounts as an estimate (shipping.js).
 */
final class ShippingCalculator
{
    private const string STANDARD_COST = '5.15';
    private const int FREE_FROM_CENTS = 100_00;

    /** @return numeric-string amount in euros */
    public function costFor(int $productsTotalInCents): string
    {
        return $productsTotalInCents >= self::FREE_FROM_CENTS ? '0.00' : self::STANDARD_COST;
    }
}
