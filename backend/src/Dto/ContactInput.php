<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contact form, open to visitors.
 */
final class ContactInput
{
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 101)]
    public string $name = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 120)]
    public string $subject = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(min: 10, max: 5000)]
    public string $message = '';

    /** Field hidden to humans: only robots fill it. */
    public string $website = '';
}
