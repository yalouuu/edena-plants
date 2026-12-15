<?php

declare(strict_types=1);

namespace App\Tests\Database;

use App\Entity\Order;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Schema\AbstractAsset;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks the rules enforced by MySQL itself, and the SQL views.
 */
final class SchemaTest extends KernelTestCase
{
    private Connection $connection;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->connection = self::getContainer()->get(Connection::class);
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testTheMigrationsMatchTheEntities(): void
    {
        // This technical table belongs to Doctrine Migrations, not to the model.
        $this->connection->getConfiguration()->setSchemaAssetsFilter(
            static fn (string|AbstractAsset $asset): bool => 'doctrine_migration_versions' !== ($asset instanceof AbstractAsset ? $asset->getName() : $asset),
        );
        $validator = new SchemaValidator($this->entityManager);

        self::assertSame([], $validator->validateMapping());
        self::assertSame([], $validator->getUpdateSchemaList());
    }

    /** @return iterable<string, array{string, string}> */
    public static function forbiddenQueries(): iterable
    {
        yield 'negative stock' => ['UPDATE plant SET stock = -1', 'chk_plant_stock'];
        yield 'negative price' => ['UPDATE plant SET price = -1', 'chk_plant_price'];
        yield 'empty order line' => ['UPDATE order_item SET quantity = 0', 'chk_order_item_quantity'];
        yield 'negative order total' => ['UPDATE customer_order SET total = -1', 'chk_order_total'];
        yield 'deleting a sold plant' => ['DELETE FROM plant WHERE id IN (SELECT plant_id FROM order_item)', 'foreign key constraint fails'];
        yield 'deleting a customer with orders' => ['DELETE FROM user_account WHERE id IN (SELECT user_id FROM customer_order)', 'foreign key constraint fails'];
    }

    #[DataProvider('forbiddenQueries')]
    public function testTheDatabaseRefusesInvalidData(string $sql, string $expectedError): void
    {
        $this->expectException(DriverException::class);
        $this->expectExceptionMessageMatches('/'.preg_quote($expectedError, '/').'/');

        $this->connection->executeStatement($sql);
    }

    public function testTheAvailableViewHidesOtherPlants(): void
    {
        $rows = $this->connection->fetchAllAssociative('SELECT variety, status, stock, cover FROM available_plant_view');

        self::assertCount(3, $rows);
        foreach ($rows as $row) {
            self::assertSame('available', $row['status']);
            self::assertGreaterThan(0, $row['stock']);
            self::assertNotNull($row['cover']);
        }
    }

    public function testTheTrackingViewSumsTheUnits(): void
    {
        $row = $this->connection->fetchAssociative("SELECT units, total, status_label FROM order_tracking_view WHERE shipping_city = 'Lyon'");

        self::assertNotFalse($row);
        self::assertSame(3, (int) $row['units']);
        self::assertSame('139.97', $row['total']);
        self::assertSame('Validée', $row['status_label']);
    }

    public function testAnOrderKeepsThePricePaid(): void
    {
        $this->connection->executeStatement('UPDATE plant SET price = 999.00');
        $order = $this->entityManager->getRepository(Order::class)->findOneBy(['shippingCity' => 'Rennes']);

        self::assertNotNull($order);
        self::assertSame('45.14', $order->getTotal());
        self::assertSame('39.99', $order->getItems()->first() ? $order->getItems()->first()->getUnitPrice() : null);
    }
}
