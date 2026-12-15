<?php

declare(strict_types=1);

namespace App\Tests\Api;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DatabaseException;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Covers the health check used by the deployment.
 */
final class HealthTest extends WebTestCase
{
    public function testItReportsAHealthyApi(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/health');

        self::assertResponseIsSuccessful();
        self::assertSame('{"status":"ok"}', $client->getResponse()->getContent());
    }

    public function testItHidesTechnicalDetailsWhenTheDatabaseIsDown(): void
    {
        $client = self::createClient();
        $connection = $this->createStub(Connection::class);
        $failure = new class('Access denied for user edena') extends \RuntimeException implements DatabaseException {};
        $connection->method('executeQuery')->willThrowException($failure);
        self::getContainer()->set('doctrine.dbal.default_connection', $connection);

        $client->request('GET', '/api/health');

        self::assertResponseStatusCodeSame(503);
        self::assertSame('{"status":"unavailable"}', $client->getResponse()->getContent());
    }

    public function testTheDocumentationIsAvailable(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/docs', server: ['HTTP_ACCEPT' => 'text/html']);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('title', 'Edena Plants API');
    }
}
