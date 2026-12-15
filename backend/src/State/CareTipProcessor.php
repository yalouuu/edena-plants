<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\CareTipInput;
use App\Entity\CareTip;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Creates or replaces a care tip.
 *
 * @implements ProcessorInterface<CareTipInput, CareTip>
 */
final readonly class CareTipProcessor implements ProcessorInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CareTip
    {
        $tip = $context['read_data'] ?? null;
        if ($tip instanceof CareTip) {
            $tip->setTitle($data->title);
            $tip->setContent($data->content);
            $tip->setIcon($data->icon);
            $tip->setPosition($data->position);
        } else {
            $tip = new CareTip($data->title, $data->content, $data->icon, $data->position);
            $this->entityManager->persist($tip);
        }
        $this->entityManager->flush();

        return $tip;
    }
}
