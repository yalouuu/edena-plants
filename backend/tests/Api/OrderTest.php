<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\Address;
use App\Entity\Order;
use App\Entity\Plant;
use App\Entity\PlantStatus;
use PHPUnit\Framework\Attributes\DataProvider;

final class OrderTest extends ApiTestCase
{
    public function testTheApiComputesThePricesAndUpdatesTheStock(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $plant = $this->plant('39.99');
        $stock = $plant->getStock();

        // The prices sent by the browser are ignored.
        $order = $this->api('POST', '/me/orders', [
            'addressId' => $this->addressOf(AppFixtures::CUSTOMER_EMAIL),
            'items' => [['plantId' => $plant->getId(), 'quantity' => 2, 'unitPrice' => '0.01']],
            'total' => '0.01',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('85.13', $order['total']);
        self::assertSame('5.15', $order['shippingCost']);
        self::assertSame('pending', $order['status']['code']);
        self::assertSame('Julien Martin', $order['shippingName']);
        self::assertSame('39.99', $order['items'][0]['unitPrice']);
        self::assertSame('Monstera Starlight', $order['items'][0]['plant']['variety']['name']);
        self::assertSame($stock - 2, $this->stockOf($plant));
    }

    public function testTheDeliveryIsFreeFrom100Euros(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $order = $this->order([[$this->plant('39.99'), 1], [$this->plant('64.99'), 1]]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('0.00', $order['shippingCost']);
        self::assertSame('104.98', $order['total']);
    }

    public function testNothingChangesWhenOnePlantIsMissing(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $available = $this->plant('39.99');
        $tooMany = $this->plant('64.99');
        $stock = $available->getStock();
        $orders = $this->entityManager()->getRepository(Order::class)->count();

        $this->order([[$available, 1], [$tooMany, $tooMany->getStock() + 1]]);

        self::assertResponseStatusCodeSame(409);
        self::assertSame($stock, $this->stockOf($available));
        self::assertSame($orders, $this->entityManager()->getRepository(Order::class)->count());
    }

    public function testAHiddenPlantCannotBeOrdered(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $hidden = $this->entityManager()->createQuery('SELECT p FROM '.Plant::class.' p JOIN p.status s WHERE s.code = :code')
            ->setParameter('code', PlantStatus::ACCLIMATING)->setMaxResults(1)->getOneOrNullResult();
        self::assertInstanceOf(Plant::class, $hidden);

        $this->order([[$hidden, 1]]);

        self::assertResponseStatusCodeSame(409);
    }

    public function testTheAddressOfSomebodyElseIsRefused(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $this->order([[$this->plant('39.99'), 1]], $this->addressOf(AppFixtures::OTHER_CUSTOMER_EMAIL));

        self::assertResponseStatusCodeSame(422);
    }

    /** @return iterable<string, array{list<array<string, int>>}> */
    public static function invalidItems(): iterable
    {
        yield 'empty cart' => [[]];
        yield 'negative quantity' => [[['plantId' => 1, 'quantity' => -3]]];
        yield 'no quantity' => [[['plantId' => 1, 'quantity' => 0]]];
        yield 'same plant twice' => [[['plantId' => 1, 'quantity' => 1], ['plantId' => 1, 'quantity' => 1]]];
    }

    /** @param list<array<string, int>> $items */
    #[DataProvider('invalidItems')]
    public function testAnInvalidCartIsRefused(array $items): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $this->api('POST', '/me/orders', ['addressId' => $this->addressOf(AppFixtures::CUSTOMER_EMAIL), 'items' => $items]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testACustomerOnlySeesTheirOwnOrders(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $orders = $this->api('GET', '/me/orders');
        self::assertCount(1, $orders);
        $reference = $orders[0]['reference'];
        $this->api('GET', "/me/orders/$reference");
        self::assertResponseIsSuccessful();

        $this->login(AppFixtures::OTHER_CUSTOMER_EMAIL);
        $this->api('GET', "/me/orders/$reference");
        self::assertResponseStatusCodeSame(404);
    }

    public function testTheNumberOfOrdersIsLimited(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $plant = $this->plant('39.99');
        $plant->setStock(50);
        $this->entityManager()->flush();
        for ($count = 0; $count < 10; ++$count) {
            $this->order([[$plant, 1]]);
            self::assertResponseStatusCodeSame(201);
        }

        $this->order([[$plant, 1]]);

        self::assertResponseStatusCodeSame(429);
    }

    public function testVisitorsCannotOrder(): void
    {
        $this->order([[$this->plant('39.99'), 1]]);

        self::assertResponseStatusCodeSame(401);
    }

    /**
     * @param list<array{Plant, int}> $lines
     *
     * @return array<array-key, mixed>
     */
    private function order(array $lines, ?int $addressId = null): array
    {
        return $this->api('POST', '/me/orders', [
            'addressId' => $addressId ?? $this->addressOf(AppFixtures::CUSTOMER_EMAIL),
            'items' => array_map(static fn (array $line): array => ['plantId' => $line[0]->getId(), 'quantity' => $line[1]], $lines),
        ]);
    }

    private function plant(string $price): Plant
    {
        $plant = $this->entityManager()->getRepository(Plant::class)->findOneBy(['price' => $price]);
        self::assertInstanceOf(Plant::class, $plant);

        return $plant;
    }

    private function stockOf(Plant $plant): int
    {
        $this->entityManager()->clear();

        return $this->entityManager()->find(Plant::class, $plant->getId())?->getStock() ?? -1;
    }

    private function addressOf(string $email): int
    {
        $address = $this->entityManager()->getRepository(Address::class)->findOneBy(['user' => $this->findUser($email)]);

        return (int) $address?->getId();
    }
}
