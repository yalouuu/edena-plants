<?php

declare(strict_types=1);

namespace App\Dto;

use App\Validator\StrongPassword;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Data sent by the registration form.
 *
 * A dedicated object lists exactly what a visitor can set: adding "role" to the request has no effect.
 */
final class RegistrationInput
{
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[StrongPassword]
    public string $password = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    public string $firstName = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    public string $lastName = '';
}
