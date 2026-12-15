<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

/**
 * Confirmation asked before an account is deleted for good.
 */
final class AccountDeletionInput
{
    #[UserPassword(message: 'Le mot de passe est incorrect.')]
    public string $password = '';
}
