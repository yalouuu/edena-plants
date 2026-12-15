<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\OrderStatus;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * New status chosen by an administrator for an order.
 */
final class OrderStatusInput
{
    #[Assert\Choice(choices: OrderStatus::CODES, message: 'Ce statut n’existe pas.')]
    public string $status = '';
}
