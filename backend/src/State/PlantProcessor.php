<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\PlantInput;
use App\Entity\Plant;
use App\Entity\PlantStatus;
use App\Entity\Variety;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Creates or replaces a plant from the back office form.
 *
 * @implements ProcessorInterface<PlantInput, Plant>
 */
final readonly class PlantProcessor implements ProcessorInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Plant
    {
        $variety = $this->entityManager->find(Variety::class, $data->varietyId)
            ?? throw new UnprocessableEntityHttpException('Cette variété n’existe pas.');
        $status = $this->entityManager->getRepository(PlantStatus::class)->findOneBy(['code' => $data->status])
            ?? throw new \LogicException('The plant statuses are missing: run the migrations.');
        if (!is_numeric($data->price)) {
            throw new \LogicException('The price is validated before this processor.');
        }

        $plant = $context['read_data'] ?? null;
        if ($plant instanceof Plant) {
            $plant->setVariety($variety);
            $plant->setStatus($status);
            $plant->setPrice($data->price);
            $plant->setSizeCm($data->sizeCm);
            $plant->setStock($data->stock);
            $plant->setSummary($data->summary);
        } else {
            $plant = new Plant($variety, $status, $data->price, $data->sizeCm, $data->stock, $data->summary);
            $this->entityManager->persist($plant);
        }
        $this->entityManager->flush();

        return $plant;
    }
}
