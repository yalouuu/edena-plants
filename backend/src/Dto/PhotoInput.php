<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Photo sent by an administrator. The type is read from the content, never from the file name.
 */
final readonly class PhotoInput
{
    public function __construct(
        #[Assert\NotNull(message: 'Choisissez une photo.')]
        #[Assert\Image(
            maxSize: '8M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            minWidth: 300,
            minHeight: 300,
            maxPixels: 25_000_000,
            detectCorrupted: true,
            mimeTypesMessage: 'Formats acceptés : JPEG, PNG et WebP.',
        )]
        public ?UploadedFile $file,
        #[Assert\NotBlank(message: 'Décrivez la photo pour les personnes malvoyantes.', normalizer: 'trim')]
        #[Assert\Length(max: 150)]
        public string $altText,
    ) {
    }
}
