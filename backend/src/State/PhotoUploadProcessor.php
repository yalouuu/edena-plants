<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\ValidatorInterface;
use App\Dto\PhotoInput;
use App\Entity\Plant;
use App\Entity\PlantPhoto;
use App\Service\PhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Adds a photo at the end of the gallery of a plant.
 *
 * @implements ProcessorInterface<Plant, Plant>
 */
final readonly class PhotoUploadProcessor implements ProcessorInterface
{
    private const int MAX_PHOTOS = 6;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private RequestStack $requestStack,
        private ValidatorInterface $validator,
        private PhotoStorage $photoStorage,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Plant
    {
        $request = $this->requestStack->getCurrentRequest();
        $file = $request?->files->get('file');
        $input = new PhotoInput($file instanceof UploadedFile ? $file : null, $request?->request->getString('altText') ?? '');
        $this->validator->validate($input);
        \assert(null !== $input->file);

        $photos = $data->getPhotos();
        if ($photos->count() >= self::MAX_PHOTOS) {
            throw new ConflictHttpException('Une plante peut avoir 6 photos au maximum.');
        }
        $lastPosition = max([-1, ...$photos->map(static fn (PlantPhoto $photo): int => $photo->getPosition())]);
        $this->entityManager->persist(new PlantPhoto($data, $this->photoStorage->store($input->file), trim($input->altText), $lastPosition + 1));
        $this->entityManager->flush();

        return $data;
    }
}
