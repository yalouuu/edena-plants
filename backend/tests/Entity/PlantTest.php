<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Plant;
use App\Entity\PlantStatus;
use App\Entity\Species;
use App\Entity\Variety;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Covers the stock rules without any database.
 */
final class PlantTest extends TestCase
{
    /** @return iterable<string, array{string, int, bool}> */
    public static function orderableCases(): iterable
    {
        yield 'available with enough stock' => [PlantStatus::AVAILABLE, 3, true];
        yield 'pre-order with enough stock' => [PlantStatus::PRE_ORDER, 1, true];
        yield 'more than the stock' => [PlantStatus::AVAILABLE, 4, false];
        yield 'no unit requested' => [PlantStatus::AVAILABLE, 0, false];
        yield 'negative quantity' => [PlantStatus::AVAILABLE, -1, false];
        yield 'still acclimating' => [PlantStatus::ACCLIMATING, 1, false];
        yield 'archived' => [PlantStatus::ARCHIVED, 1, false];
    }

    #[DataProvider('orderableCases')]
    public function testItKnowsWhetherItCanBeOrdered(string $status, int $quantity, bool $expected): void
    {
        self::assertSame($expected, $this->plant($status)->canBeOrdered($quantity));
    }

    public function testItUpdatesTheStock(): void
    {
        $plant = $this->plant(PlantStatus::AVAILABLE);

        $plant->removeFromStock(2);
        self::assertSame(1, $plant->getStock());

        $plant->returnToStock(2);
        self::assertSame(3, $plant->getStock());
    }

    public function testItRefusesToOversell(): void
    {
        $this->expectException(\DomainException::class);

        $this->plant(PlantStatus::AVAILABLE)->removeFromStock(4);
    }

    private function plant(string $status): Plant
    {
        $variety = new Variety('Monstera Test', new Species('Monstera'), 'Description');

        return new Plant($variety, new PlantStatus($status, $status), '10.00', 15, 3, 'Summary');
    }
}
