<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\Address;
use App\Entity\Conversation;
use App\Entity\Order;
use App\Entity\User;

final class AccountTest extends ApiTestCase
{
    private const array ADDRESS = ['street' => '12 rue des Lilas', 'postalCode' => '69003', 'city' => 'Lyon', 'country' => 'FR'];

    public function testACustomerUpdatesTheirName(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $profile = $this->api('PATCH', '/me', ['firstName' => 'Jules']);

        self::assertResponseIsSuccessful();
        self::assertSame('Jules', $profile['firstName']);
        self::assertSame('Jules', $this->api('GET', '/me')['firstName']);
    }

    public function testTheRoleAndTheEmailCannotBeChanged(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $this->api('PATCH', '/me', ['firstName' => 'Jules', 'roles' => ['ROLE_ADMIN'], 'role' => '/api/roles/1', 'email' => 'other@edena.test']);
        // The request itself works: only the forbidden fields are ignored.
        self::assertResponseIsSuccessful();

        $profile = $this->api('GET', '/me');
        self::assertSame(['ROLE_CUSTOMER'], $profile['roles']);
        self::assertSame(AppFixtures::CUSTOMER_EMAIL, $profile['email']);
    }

    public function testAnEmptyNameIsRefused(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);

        self::assertSame(['lastName'], self::invalidFields($this->api('PATCH', '/me', ['lastName' => ''])));
    }

    public function testChangingThePasswordNeedsTheCurrentOne(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $response = $this->api('POST', '/me/password', ['currentPassword' => 'wrong', 'newPassword' => 'Nouveau-Secret-1']);
        self::assertSame(['currentPassword'], self::invalidFields($response));

        $this->api('POST', '/me/password', ['currentPassword' => AppFixtures::PASSWORD, 'newPassword' => 'Nouveau-Secret-1']);
        self::assertResponseStatusCodeSame(204);

        $this->login(AppFixtures::CUSTOMER_EMAIL);
        self::assertResponseStatusCodeSame(401);
        $this->login(AppFixtures::CUSTOMER_EMAIL, 'Nouveau-Secret-1');
        self::assertResponseIsSuccessful();
    }

    public function testTheNewPasswordFollowsThePolicy(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $response = $this->api('POST', '/me/password', ['currentPassword' => AppFixtures::PASSWORD, 'newPassword' => 'faible']);

        self::assertSame(['newPassword'], self::invalidFields($response));
    }

    public function testACustomerManagesTheirAddresses(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $before = count($this->api('GET', '/me/addresses'));

        $created = $this->api('POST', '/me/addresses', self::ADDRESS);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Lyon', $created['city']);
        self::assertCount($before + 1, $this->api('GET', '/me/addresses'));

        $updated = $this->api('PUT', '/me/addresses/'.$created['id'], ['city' => 'Villeurbanne'] + self::ADDRESS);
        self::assertResponseIsSuccessful();
        self::assertSame($created['id'], $updated['id']);
        self::assertSame('Villeurbanne', $updated['city']);

        $this->api('DELETE', '/me/addresses/'.$created['id']);
        self::assertResponseStatusCodeSame(204);
        self::assertCount($before, $this->api('GET', '/me/addresses'));
    }

    public function testAnInvalidAddressIsRefused(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $response = $this->api('POST', '/me/addresses', ['street' => '', 'postalCode' => 'ABC', 'city' => '', 'country' => 'US']);

        self::assertEqualsCanonicalizing(['street', 'postalCode', 'city', 'country'], self::invalidFields($response));
    }

    public function testACustomerCannotReachTheAddressOfSomebodyElse(): void
    {
        $address = $this->entityManager()->getRepository(Address::class)
            ->findOneBy(['user' => $this->findUser(AppFixtures::CUSTOMER_EMAIL)]);
        $path = '/me/addresses/'.$address?->getId();

        // Even an administrator: these routes are strictly personal.
        foreach ([AppFixtures::OTHER_CUSTOMER_EMAIL, AppFixtures::ADMIN_EMAIL] as $email) {
            $this->login($email);
            $this->api('GET', $path);
            self::assertResponseStatusCodeSame(404);
            $this->api('PUT', $path, self::ADDRESS);
            self::assertResponseStatusCodeSame(404);
            $this->api('DELETE', $path);
            self::assertResponseStatusCodeSame(404);
        }
    }

    public function testTheNumberOfAddressesIsLimited(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        for ($count = count($this->api('GET', '/me/addresses')); $count < 10; ++$count) {
            $this->api('POST', '/me/addresses', self::ADDRESS);
            self::assertResponseStatusCodeSame(201);
        }

        $this->api('POST', '/me/addresses', self::ADDRESS);

        self::assertResponseStatusCodeSame(422);
    }

    public function testDeletingTheAccountErasesPersonalDataButKeepsTheOrders(): void
    {
        $userId = $this->findUser(AppFixtures::CUSTOMER_EMAIL)->getId();
        $orderCount = $this->entityManager()->getRepository(Order::class)->count(['user' => $userId]);
        self::assertGreaterThan(0, $orderCount);
        $this->login(AppFixtures::CUSTOMER_EMAIL);

        $this->api('POST', '/me/deletion', ['password' => AppFixtures::PASSWORD]);
        self::assertResponseStatusCodeSame(204);

        $this->entityManager()->clear();
        $user = $this->entityManager()->find(User::class, $userId);
        self::assertTrue($user?->isDeleted());
        self::assertStringEndsWith('@example.invalid', $user->getEmail());
        self::assertSame('Compte supprimé', $user->getFirstName().' '.$user->getLastName());
        self::assertSame(0, $this->entityManager()->getRepository(Address::class)->count(['user' => $userId]));

        $orders = $this->entityManager()->getRepository(Order::class)->findBy(['user' => $userId]);
        self::assertCount($orderCount, $orders);
        foreach ($orders as $order) {
            self::assertSame('Compte supprimé', $order->getShippingName());
            self::assertSame('Adresse supprimée', $order->getShippingStreet());
        }

        self::assertSame(0, $this->entityManager()->getRepository(Conversation::class)->count(['contactEmail' => AppFixtures::CUSTOMER_EMAIL]));

        $this->api('GET', '/me');
        self::assertResponseStatusCodeSame(401);
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        self::assertResponseStatusCodeSame(401);
    }

    public function testTheAccountStaysWhileAnOrderIsOnItsWay(): void
    {
        $this->login(AppFixtures::OTHER_CUSTOMER_EMAIL);
        $this->api('POST', '/me/deletion', ['password' => AppFixtures::PASSWORD]);

        self::assertResponseStatusCodeSame(409);
        $this->entityManager()->clear();
        self::assertFalse($this->findUser(AppFixtures::OTHER_CUSTOMER_EMAIL)->isDeleted());
    }

    public function testDeletingTheAccountNeedsThePassword(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);

        self::assertSame(['password'], self::invalidFields($this->api('POST', '/me/deletion', ['password' => 'wrong'])));
    }

    public function testAnAdministratorCannotDeleteTheirAccount(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $this->api('POST', '/me/deletion', ['password' => AppFixtures::PASSWORD]);

        self::assertResponseStatusCodeSame(409);
    }

    public function testVisitorsCannotReachAnyOfIt(): void
    {
        foreach ([['PATCH', '/me'], ['POST', '/me/password'], ['POST', '/me/deletion'], ['GET', '/me/addresses'], ['POST', '/me/addresses']] as [$method, $path]) {
            $this->api($method, $path, ['firstName' => 'x']);
            self::assertResponseStatusCodeSame(401, "$method $path");
        }
    }
}
