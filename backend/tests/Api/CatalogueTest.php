<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\Plant;
use App\Entity\PlantStatus;
use App\Entity\Species;
use PHPUnit\Framework\Attributes\DataProvider;

final class CatalogueTest extends ApiTestCase
{
    public function testVisitorsOnlySeePlantsTheyCanOrder(): void
    {
        $plants = $this->api('GET', '/plants');

        self::assertResponseIsSuccessful();
        self::assertCount(4, $plants);
        self::assertEqualsCanonicalizing(
            [PlantStatus::AVAILABLE, PlantStatus::AVAILABLE, PlantStatus::AVAILABLE, PlantStatus::PRE_ORDER],
            array_column(array_column($plants, 'status'), 'code'),
        );
    }

    public function testAdministratorsSeeEveryPlant(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);

        self::assertCount(5, $this->api('GET', '/admin/plants'));
        // The shop itself is the same for everyone.
        self::assertCount(4, $this->api('GET', '/plants'));
    }

    public function testAHiddenPlantCannotBeOpenedDirectly(): void
    {
        $id = $this->plantId('Alocasia Black Velvet');
        $this->api('GET', "/plants/$id");
        self::assertResponseStatusCodeSame(404);

        $this->login(AppFixtures::ADMIN_EMAIL);
        $this->api('GET', "/admin/plants/$id");
        self::assertResponseIsSuccessful();
    }

    public function testThePlantPageHasEverythingItNeeds(): void
    {
        $plant = $this->api('GET', '/plants/'.$this->plantId('Monstera Starlight'));

        self::assertSame('39.99', $plant['price']);
        self::assertSame(8, $plant['stock']);
        self::assertSame('Monstera Starlight', $plant['variety']['name']);
        self::assertSame('Monstera', $plant['variety']['species']['name']);
        self::assertNotEmpty($plant['variety']['description']);
        self::assertCount(2, $plant['photos']);
        self::assertNotEmpty($plant['photos'][0]['altText']);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function filters(): iterable
    {
        yield 'status' => ['status=pre_order', ['Monstera Bulbasaur']];
        yield 'search, any case' => ['search=WHITE', ['Monstera White Monster']];
        yield 'search without result' => ['search=cactus', []];
        // "%" must be read as text, not as the SQL wildcard.
        yield 'search with a wildcard' => ['search=%25', []];
        yield 'cheapest first' => ['order[price]=asc', ['Monstera Starlight', 'Monstera Bulbasaur', 'Monstera White Monster', 'Monstera Starlight']];
        yield 'name, descending' => ['order[name]=desc&status=available&search=White', ['Monstera White Monster']];
        yield 'hidden status' => ['status=acclimating', []];
    }

    /** @param list<string> $expected */
    #[DataProvider('filters')]
    public function testItFiltersAndSorts(string $query, array $expected): void
    {
        $plants = $this->api('GET', '/plants?'.$query);

        self::assertResponseIsSuccessful();
        self::assertSame($expected, array_column(array_column($plants, 'variety'), 'name'));
    }

    public function testItFiltersBySpecies(): void
    {
        $species = $this->entityManager()->getRepository(Species::class)->findOneBy(['name' => 'Alocasia']);

        self::assertCount(0, $this->api('GET', '/plants?species='.$species?->getId()));
    }

    public function testItLoadsThePlantsOfACart(): void
    {
        $visible = $this->plantId('Monstera Starlight');
        $hidden = $this->plantId('Alocasia Black Velvet');

        $plants = $this->api('GET', "/plants?id[]=$visible&id[]=$hidden&itemsPerPage=50");

        self::assertSame([$visible], array_column($plants, 'id'));
    }

    public function testItListsTheFilterOptions(): void
    {
        self::assertSame(['Alocasia', 'Monstera'], array_column($this->api('GET', '/species'), 'name'));
        self::assertCount(4, $this->api('GET', '/varieties'));
    }

    public function testItListsTheCareTipsInOrder(): void
    {
        $tips = $this->api('GET', '/care_tips');

        self::assertCount(6, $tips);
        self::assertSame([1, 2, 3, 4, 5, 6], array_column($tips, 'position'));
        self::assertNotEmpty($tips[0]['title']);
        self::assertNotEmpty($tips[0]['content']);
    }

    public function testItReturnsTheTotalForThePagination(): void
    {
        $this->client->request('GET', '/api/plants', server: ['HTTP_ACCEPT' => 'application/ld+json']);
        $page = json_decode((string) $this->client->getResponse()->getContent(), true);

        self::assertIsArray($page);
        self::assertSame(4, $page['totalItems']);
        self::assertCount(4, $page['member']);
    }

    private function plantId(string $variety): int
    {
        $plant = $this->entityManager()
            ->createQuery('SELECT p FROM '.Plant::class.' p JOIN p.variety v WHERE v.name = :name ORDER BY p.price')
            ->setParameter('name', $variety)->setMaxResults(1)->getOneOrNullResult();
        self::assertInstanceOf(Plant::class, $plant);

        return (int) $plant->getId();
    }

    public function testAVisitorCannotLoadTheWholeCatalogueAtOnce(): void
    {
        $model = $this->entityManager()->getRepository(Plant::class)->findOneBy(['stock' => 10]);
        self::assertInstanceOf(Plant::class, $model);
        for ($index = 0; $index < 60; ++$index) {
            $this->entityManager()->persist(new Plant($model->getVariety(), $model->getStatus(), '10.00', 15, 1, 'Summary'));
        }
        $this->entityManager()->flush();

        // A huge page would let anyone slow down the server.
        self::assertCount(50, $this->api('GET', '/plants?itemsPerPage=100000'));
        self::assertCount(12, $this->api('GET', '/plants'));
    }
}
