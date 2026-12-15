<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\OrderStatusInput;
use App\Entity\Order;
use App\Entity\OrderStatus;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Moves an order to another status. A cancellation puts the plants back on sale.
 *
 * @implements ProcessorInterface<OrderStatusInput, Order>
 */
final readonly class OrderStatusProcessor implements ProcessorInterface
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Order
    {
        $order = $context['read_data'] ?? null;
        \assert($order instanceof Order);
        $status = $this->entityManager->getRepository(OrderStatus::class)->findOneBy(['code' => $data->status])
            ?? throw new \LogicException('The order statuses are missing: run the migrations.');

        return $this->entityManager->wrapInTransaction(fn (): Order => $this->changeStatus($order, $status));
    }

    private function changeStatus(Order $order, OrderStatus $status): Order
    {
        // Two clicks on "cancel" must not return the plants twice: the second one waits here.
        $this->entityManager->refresh($order, LockMode::PESSIMISTIC_WRITE);
        if ($order->isClosed()) {
            throw new ConflictHttpException('Cette commande est terminée : son statut ne peut plus changer.');
        }

        if (OrderStatus::CANCELLED === $status->getCode()) {
            foreach ($order->getItems() as $item) {
                $this->entityManager->refresh($item->getPlant(), LockMode::PESSIMISTIC_WRITE);
                $item->getPlant()->returnToStock($item->getQuantity());
            }
        }
        $order->setStatus($status);

        return $order;
    }
}
