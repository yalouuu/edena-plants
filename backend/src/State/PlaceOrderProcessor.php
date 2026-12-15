<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\OrderInput;
use App\Entity\Address;
use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\Plant;
use App\Entity\User;
use App\Service\ShippingCalculator;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Turns a cart into an order.
 *
 * Everything happens in one transaction: either the order exists and the stock is updated,
 * or nothing changes at all.
 *
 * @implements ProcessorInterface<OrderInput, Order>
 */
final readonly class PlaceOrderProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentUser $currentUser,
        private ShippingCalculator $shippingCalculator,
        #[Target('order_placement.limiter')]
        private RateLimiterFactoryInterface $orderLimiter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Order
    {
        $user = $this->currentUser->get();
        // Without online payment, a script could otherwise book the whole stock.
        if (!$this->orderLimiter->create((string) $user->getId())->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException(message: 'Trop de commandes en peu de temps. Réessayez plus tard.');
        }

        $address = $this->entityManager->getRepository(Address::class)->findOneBy(['id' => $data->addressId, 'user' => $user])
            ?? throw new UnprocessableEntityHttpException('Cette adresse de livraison n’existe pas.');

        return $this->entityManager->wrapInTransaction(fn (): Order => $this->placeOrder($data, $user, $address));
    }

    private function placeOrder(OrderInput $data, User $user, Address $address): Order
    {
        $quantities = array_column($data->items, 'quantity', 'plantId');
        $plants = $this->lockPlants(array_keys($quantities));

        $productsTotal = 0;
        foreach ($quantities as $plantId => $quantity) {
            $plant = $plants[$plantId] ?? null;
            if (null === $plant || !$plant->canBeOrdered($quantity)) {
                throw new ConflictHttpException(sprintf('La plante « %s » n’est plus disponible dans cette quantité.', $plant?->getVariety()->getName() ?? 'demandée'));
            }
            $productsTotal += (int) round((float) $plant->getPrice() * 100) * $quantity;
        }

        $status = $this->entityManager->getRepository(OrderStatus::class)->findOneBy(['code' => OrderStatus::PENDING])
            ?? throw new \LogicException('The order statuses are missing: run the migrations.');
        $order = new Order($user, $status, $address, $this->shippingCalculator->costFor($productsTotal));
        foreach ($quantities as $plantId => $quantity) {
            $plants[$plantId]->removeFromStock($quantity);
            $order->addItem($plants[$plantId], $quantity);
        }
        $this->entityManager->persist($order);

        return $order;
    }

    /**
     * Reads the plants and locks their rows until the end of the transaction.
     *
     * Without the lock, two customers could read "1 left" at the same time and both buy it. Rows
     * are always locked in the same order, so two orders never wait for each other forever.
     *
     * @param list<int> $ids
     *
     * @return array<int, Plant> plants indexed by identifier
     */
    private function lockPlants(array $ids): array
    {
        /** @var list<Plant> $plants */
        $plants = $this->entityManager->createQueryBuilder()
            ->select('plant')->from(Plant::class, 'plant')
            ->where('plant.id IN (:ids)')->setParameter('ids', $ids)
            ->orderBy('plant.id')
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult();

        return array_combine(array_map(static fn (Plant $plant): int => (int) $plant->getId(), $plants), $plants);
    }
}
