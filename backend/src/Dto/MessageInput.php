<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Answer added to a conversation.
 */
final class MessageInput
{
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 5000)]
    public string $content = '';
}
