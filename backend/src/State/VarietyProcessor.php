<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\ValidatorInterface;
use App\Dto\VarietyInput;
use App\Entity\Species;
use App\Entity\Variety;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Creates or replaces a variety, and its species when it is new.
 *
 * @implements ProcessorInterface<VarietyInput, Variety>
 */
final readonly class VarietyProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Variety
    {
        $speciesName = trim($data->species);
        $species = $this->entityManager->getRepository(Species::class)->findOneBy(['name' => $speciesName]);
        if (null === $species) {
            $species = new Species($speciesName);
            $this->entityManager->persist($species);
        }

        $variety = $context['read_data'] ?? null;
        if ($variety instanceof Variety) {
            $variety->setName(trim($data->name));
            $variety->setSpecies($species);
            $variety->setDescription($data->description);
        } else {
            $variety = new Variety(trim($data->name), $species, $data->description);
            $this->entityManager->persist($variety);
        }
        // Finds a name that is already used. Nothing is saved when it fails.
        $this->validator->validate($variety);
        $this->entityManager->flush();

        return $variety;
    }
}
