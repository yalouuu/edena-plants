<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

/**
 * Stores the plant photos.
 *
 * Each photo is drawn again and saved as WebP. The result is lighter, has no metadata (a phone
 * writes the GPS position in its photos), and cannot hide a script behind an image.
 */
final readonly class PhotoStorage
{
    private const string PUBLIC_FOLDER = '/uploads/plants/';
    private const int MAX_SIDE = 1600;
    private const int QUALITY = 82;

    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private string $publicDirectory,
        private Filesystem $filesystem,
    ) {
    }

    /** @return string public path of the new file */
    public function store(File $file): string
    {
        $source = imagecreatefromstring($file->getContent())
            ?: throw new \RuntimeException('The image cannot be read.');
        $image = $this->resize($this->straighten($source, $file));

        // The name is random: a name chosen by the sender could overwrite another file.
        $path = self::PUBLIC_FOLDER.bin2hex(random_bytes(16)).'.webp';
        $this->filesystem->mkdir($this->publicDirectory.self::PUBLIC_FOLDER);
        if (!imagewebp($image, $this->publicDirectory.$path, self::QUALITY)) {
            throw new \RuntimeException('The image cannot be saved.');
        }

        return $path;
    }

    public function delete(string $path): void
    {
        // Only a file name is kept, so a path like "../../.env" can never leave the folder.
        $this->filesystem->remove($this->publicDirectory.self::PUBLIC_FOLDER.basename($path));
    }

    /** Phones store the photo as the sensor sees it, with the rotation in the metadata. */
    private function straighten(\GdImage $image, File $file): \GdImage
    {
        if ('image/jpeg' !== $file->getMimeType()) {
            return $image;
        }
        $metadata = @exif_read_data($file->getPathname());
        $angle = match ($metadata['Orientation'] ?? 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        return 0 === $angle ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function resize(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));

        // Always copied: the palette images (PNG) must become true colour for WebP.
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $resized;
    }
}
