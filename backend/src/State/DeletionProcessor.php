<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Plant;
use App\Entity\PlantPhoto;
use App\Service\PhotoStorage;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Deletes an element of the back office, with its photos.
 *
 * The database refuses to delete what an order or another element still uses: this class turns that
 * refusal into a message for the administrator.
 *
 * @implements ProcessorInterface<object, null>
 */
final readonly class DeletionProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PhotoStorage $photoStorage,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $paths = match (true) {
            $data instanceof Plant => $data->getPhotos()->map(static fn (PlantPhoto $photo): string => $photo->getPath())->toArray(),
            $data instanceof PlantPhoto => [$data->getPath()],
            default => [],
        };

        try {
            $this->entityManager->remove($data);
            $this->entityManager->flush();
        } catch (ForeignKeyConstraintViolationException) {
            throw new ConflictHttpException($data instanceof Plant ? 'Cette plante apparaît dans une commande. Archivez-la pour la retirer de la boutique.' : 'Cet élément est encore utilisé.');
        }

        // Files are removed last: a failed deletion must not leave a plant without its photos.
        $photos = $this->entityManager->getRepository(PlantPhoto::class);
        foreach (array_unique($paths) as $path) {
            if (0 === $photos->count(['path' => $path])) {
                $this->photoStorage->delete($path);
            }
        }

        return null;
    }
}
