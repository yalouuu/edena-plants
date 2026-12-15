<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Helpers shared by the API tests. Each test runs in a transaction that is rolled back afterwards.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        // A test never starts with the attempts of the previous ones.
        $counters = self::getContainer()->get('cache.rate_limiter');
        self::assertInstanceOf(CacheItemPoolInterface::class, $counters);
        $counters->clear();
    }

    /**
     * Sends a JSON request and returns the decoded answer.
     *
     * @param array<string, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    protected function api(string $method, string $path, array $data = []): array
    {
        $contentType = 'PATCH' === $method ? 'application/merge-patch+json' : 'application/json';
        $this->client->request($method, '/api'.$path, server: [
            'CONTENT_TYPE' => $contentType,
            'HTTP_ACCEPT' => 'application/json',
        ], content: [] === $data ? null : json_encode($data, \JSON_THROW_ON_ERROR));

        $content = (string) $this->client->getResponse()->getContent();
        $decoded = '' === $content ? [] : json_decode($content, true, flags: \JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    protected function login(string $email, string $password = AppFixtures::PASSWORD): void
    {
        $this->api('POST', '/login', ['email' => $email, 'password' => $password]);
    }

    protected function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    protected function findUser(string $email): User
    {
        $user = $this->entityManager()->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);

        return $user;
    }

    /**
     * Lists the fields refused by the validation.
     *
     * @param array<array-key, mixed> $response
     *
     * @return list<string>
     */
    protected static function invalidFields(array $response): array
    {
        self::assertResponseStatusCodeSame(422);
        self::assertIsArray($response['violations'] ?? null);

        return array_values(array_unique(array_column($response['violations'], 'propertyPath')));
    }
}
