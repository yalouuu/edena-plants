<?php

declare(strict_types=1);

namespace App\Dto;

use App\Validator\StrongPassword;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

/**
 * The current password is asked again, so an unattended computer is not enough to steal an account.
 */
final class PasswordChangeInput
{
    #[UserPassword(message: 'Le mot de passe actuel est incorrect.')]
    public string $currentPassword = '';

    #[StrongPassword]
    public string $newPassword = '';
}
