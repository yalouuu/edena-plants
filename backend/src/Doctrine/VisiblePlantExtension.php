<?php

declare(strict_types=1);

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Api\BackOffice;
use App\Entity\Plant;
use App\Entity\PlantStatus;
use Doctrine\ORM\QueryBuilder;

/**
 * Hides acclimating and archived plants from the shop. Only the back office (/admin) shows them.
 *
 * The rule is added to the SQL query itself, so it covers the lists, the searches and the direct links.
 */
final readonly class VisiblePlantExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->restrict($queryBuilder, $queryNameGenerator, $resourceClass, $operation);
    }

    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->restrict($queryBuilder, $queryNameGenerator, $resourceClass, $operation);
    }

    private function restrict(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation): void
    {
        if (Plant::class !== $resourceClass || BackOffice::contains($operation)) {
            return;
        }

        $alias = $queryNameGenerator->generateJoinAlias('visible_status');
        $parameter = $queryNameGenerator->generateParameterName('visible_codes');
        $queryBuilder
            ->innerJoin($queryBuilder->getRootAliases()[0].'.status', $alias)
            ->andWhere("$alias.code IN (:$parameter)")
            ->setParameter($parameter, [PlantStatus::AVAILABLE, PlantStatus::PRE_ORDER]);
    }
}
