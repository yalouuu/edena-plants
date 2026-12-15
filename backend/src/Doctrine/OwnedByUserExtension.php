<?php

declare(strict_types=1);

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operation;
use App\Entity\Address;
use App\Entity\Order;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Limits personal data to its owner, directly in the SQL query.
 *
 * Trying the number of somebody else's address answers 404, as if it did not exist. Only the back
 * office operations (/admin) are left out: they have their own access rule.
 */
final readonly class OwnedByUserExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    private const array OWNED_RESOURCES = [Address::class, Order::class];

    public function __construct(private Security $security)
    {
    }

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
        $isBackOffice = $operation instanceof HttpOperation && str_starts_with((string) $operation->getUriTemplate(), '/admin/');
        if ($isBackOffice || !in_array($resourceClass, self::OWNED_RESOURCES, true)) {
            return;
        }

        $parameter = $queryNameGenerator->generateParameterName('owner');
        $queryBuilder
            ->andWhere($queryBuilder->getRootAliases()[0].".user = :$parameter")
            ->setParameter($parameter, $this->security->getUser());
    }
}
