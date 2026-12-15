<?php

declare(strict_types=1);

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Plant;
use App\Entity\PlantStatus;
use App\Entity\Role;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Hides acclimating and archived plants from everyone except administrators.
 *
 * The rule is added to the SQL query itself, so it covers the lists, the searches and the direct links.
 */
final readonly class VisiblePlantExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    public function __construct(private Security $security)
    {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->restrict($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->restrict($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    private function restrict(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass): void
    {
        if (Plant::class !== $resourceClass || $this->security->isGranted(Role::ADMIN)) {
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
