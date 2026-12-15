<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use Symfony\Component\BrowserKit\Cookie;

final class AuthenticationTest extends ApiTestCase
{
    public function testTheTokenIsOnlyStoredInAProtectedCookie(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);

        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('token', (string) $this->client->getResponse()->getContent());
        $cookies = $this->client->getResponse()->headers->getCookies();
        self::assertCount(1, $cookies);
        self::assertSame('BEARER', $cookies[0]->getName());
        self::assertTrue($cookies[0]->isHttpOnly());
        self::assertSame('strict', $cookies[0]->getSameSite());
        self::assertSame('/api', $cookies[0]->getPath());
    }

    public function testACustomerReadsTheirOwnProfile(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $profile = $this->api('GET', '/me');

        self::assertResponseIsSuccessful();
        self::assertSame(AppFixtures::CUSTOMER_EMAIL, $profile['email']);
        self::assertSame(['ROLE_CUSTOMER'], $profile['roles']);
        self::assertArrayNotHasKey('password', $profile);
    }

    public function testAVisitorHasNoProfile(): void
    {
        $this->api('GET', '/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testAnUnknownEmailAndAWrongPasswordGiveTheSameAnswer(): void
    {
        $wrongPassword = $this->api('POST', '/login', ['email' => AppFixtures::CUSTOMER_EMAIL, 'password' => 'wrong']);
        self::assertResponseStatusCodeSame(401);
        $unknownEmail = $this->api('POST', '/login', ['email' => 'nobody@edena.test', 'password' => 'wrong']);
        self::assertResponseStatusCodeSame(401);

        // Otherwise an attacker could find out who has an account.
        self::assertSame($wrongPassword, $unknownEmail);
    }

    public function testABannedAccountCannotLogIn(): void
    {
        $response = $this->api('POST', '/login', ['email' => AppFixtures::BANNED_EMAIL, 'password' => AppFixtures::PASSWORD]);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('Ce compte est désactivé. Contactez la boutique.', $response['message']);
    }

    public function testABanEndsTheCurrentSession(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $this->findUser(AppFixtures::CUSTOMER_EMAIL)->ban();
        $this->entityManager()->flush();

        $this->api('GET', '/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testItSlowsDownPasswordGuessing(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->login(AppFixtures::CUSTOMER_EMAIL, 'wrong');
        }

        // Even the right password is refused for a while.
        $this->login(AppFixtures::CUSTOMER_EMAIL);

        self::assertResponseStatusCodeSame(401);
        self::assertStringContainsString('tentatives', (string) $this->client->getResponse()->getContent());
    }

    public function testLoggingOutRemovesTheCookie(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $this->api('POST', '/logout');
        self::assertResponseStatusCodeSame(204);

        $this->api('GET', '/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testAForgedTokenIsRefused(): void
    {
        $payload = base64_encode((string) json_encode(['username' => AppFixtures::ADMIN_EMAIL, 'roles' => ['ROLE_ADMIN'], 'exp' => time() + 3600]));
        $unsigned = base64_encode('{"alg":"none","typ":"JWT"}').'.'.$payload.'.';

        $this->client->request('GET', '/api/me', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$unsigned]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testAnInvalidSessionDoesNotBlockThePublicPages(): void
    {
        // For example after the keys were renewed.
        $this->client->getCookieJar()->set(new Cookie('BEARER', 'signed.with.old-keys', path: '/api', domain: 'localhost'));

        $this->api('GET', '/plants');
        self::assertResponseIsSuccessful();
        $this->api('GET', '/me');
        self::assertResponseStatusCodeSame(401);
        $this->api('GET', '/admin/orders');
        self::assertResponseStatusCodeSame(401);

        $this->login(AppFixtures::CUSTOMER_EMAIL);
        self::assertResponseIsSuccessful();
        $this->api('GET', '/me');
        self::assertResponseIsSuccessful();
    }

    public function testABannedCustomerStillSeesTheShop(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $this->findUser(AppFixtures::CUSTOMER_EMAIL)->ban();
        $this->entityManager()->flush();

        $this->api('GET', '/plants');

        self::assertResponseIsSuccessful();
    }
}
