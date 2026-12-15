<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Compound;

/**
 * Password policy of the shop. The front end shows the same rules while the user types.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class StrongPassword extends Compound
{
    /**
     * @param array<string, mixed> $options
     *
     * @return list<Constraint>
     */
    protected function getConstraints(array $options): array
    {
        return [
            new Assert\NotBlank(),
            // The upper limit avoids very long values that would make hashing expensive.
            new Assert\Length(min: 12, max: 128, minMessage: 'Le mot de passe doit contenir au moins 12 caractères.'),
            new Assert\Regex('/\d/', message: 'Le mot de passe doit contenir un chiffre.'),
            new Assert\Regex('/\p{Lu}/u', message: 'Le mot de passe doit contenir une majuscule.'),
            new Assert\Regex('/[^\p{L}\d\s]/u', message: 'Le mot de passe doit contenir un caractère spécial.'),
        ];
    }
}
