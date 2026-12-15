<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use PHPUnit\Framework\Attributes\DataProvider;

final class RegistrationTest extends ApiTestCase
{
    private const array VALID_DATA = [
        'email' => 'Nouveau@Edena.test',
        'password' => 'Motdepasse12!',
        'firstName' => 'Alex',
        'lastName' => 'Petit',
    ];

    public function testAVisitorCanCreateAnAccountAndLogIn(): void
    {
        $account = $this->api('POST', '/register', self::VALID_DATA);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('nouveau@edena.test', $account['email']);
        self::assertSame(['ROLE_CUSTOMER'], $account['roles']);
        self::assertArrayNotHasKey('password', $account);

        $this->login('nouveau@edena.test', 'Motdepasse12!');
        self::assertResponseIsSuccessful();
    }

    public function testThePasswordIsHashed(): void
    {
        $this->api('POST', '/register', self::VALID_DATA);

        $hash = $this->findUser('nouveau@edena.test')->getPassword();
        self::assertNotSame('Motdepasse12!', $hash);
        self::assertTrue(password_verify('Motdepasse12!', $hash));
    }

    public function testAVisitorCannotBecomeAdministrator(): void
    {
        $account = $this->api('POST', '/register', self::VALID_DATA + ['role' => 'ROLE_ADMIN', 'roles' => ['ROLE_ADMIN']]);

        self::assertSame(['ROLE_CUSTOMER'], $account['roles']);
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function invalidData(): iterable
    {
        yield 'short password' => [['password' => 'Court1!'], 'password'];
        yield 'password without digit' => [['password' => 'MotdepasseAA!'], 'password'];
        yield 'password without uppercase' => [['password' => 'motdepasse12!'], 'password'];
        yield 'password without special character' => [['password' => 'Motdepasse123'], 'password'];
        yield 'invalid email' => [['email' => 'not-an-email'], 'email'];
        yield 'email already used' => [['email' => AppFixtures::CUSTOMER_EMAIL], 'email'];
        yield 'email already used, other case' => [['email' => 'JULIEN@edena.test'], 'email'];
        yield 'missing first name' => [['firstName' => ''], 'firstName'];
        yield 'last name made of spaces' => [['lastName' => '   '], 'lastName'];
    }

    /** @param array<string, string> $change */
    #[DataProvider('invalidData')]
    public function testItRefusesInvalidData(array $change, string $expectedField): void
    {
        $response = $this->api('POST', '/register', $change + self::VALID_DATA);

        self::assertSame([$expectedField], self::invalidFields($response));
        self::assertStringNotContainsString('This value', (string) json_encode($response), 'Messages must be in French.');
    }

    public function testItLimitsMassRegistrations(): void
    {
        foreach (range(1, 3) as $number) {
            $this->api('POST', '/register', ['email' => "user$number@edena.test"] + self::VALID_DATA);
            self::assertResponseStatusCodeSame(201);
        }

        $this->api('POST', '/register', self::VALID_DATA);

        self::assertResponseStatusCodeSame(429);
    }
}
