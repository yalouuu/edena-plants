<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\CareTip;
use App\Entity\Conversation;
use App\Entity\Order;
use App\Entity\Plant;

final class AdminBackOfficeTest extends ApiTestCase
{
    public function testTheShopFollowsAnOrderUntilItsDelivery(): void
    {
        $reference = $this->orderOf(AppFixtures::OTHER_CUSTOMER_EMAIL)->getReference();
        $this->login(AppFixtures::ADMIN_EMAIL);
        self::assertCount(2, $this->api('GET', '/admin/orders'));
        self::assertSame([$reference], array_column($this->api('GET', '/admin/orders?status=confirmed'), 'reference'));
        self::assertSame(AppFixtures::OTHER_CUSTOMER_EMAIL, $this->api('GET', "/admin/orders/$reference")['user']['email']);

        foreach (['preparing', 'shipped', 'delivered'] as $status) {
            $order = $this->api('PUT', "/admin/orders/$reference/status", ['status' => $status]);
            self::assertResponseIsSuccessful();
            self::assertSame($status, $order['status']['code']);
        }

        $this->api('PUT', "/admin/orders/$reference/status", ['status' => 'pending']);
        self::assertResponseStatusCodeSame(409);
    }

    public function testACancelledOrderReturnsItsPlantsOnce(): void
    {
        $order = $this->orderOf(AppFixtures::OTHER_CUSTOMER_EMAIL);
        $stocks = [];
        foreach ($order->getItems() as $item) {
            $stocks[$item->getPlant()->getId()] = $item->getPlant()->getStock() + $item->getQuantity();
        }
        $this->login(AppFixtures::ADMIN_EMAIL);
        $path = '/admin/orders/'.$order->getReference().'/status';

        $this->api('PUT', $path, ['status' => 'cancelled']);
        self::assertResponseIsSuccessful();
        $this->api('PUT', $path, ['status' => 'cancelled']);
        self::assertResponseStatusCodeSame(409);

        $this->entityManager()->clear();
        foreach ($stocks as $plantId => $stock) {
            self::assertSame($stock, $this->entityManager()->find(Plant::class, $plantId)?->getStock());
        }
    }

    public function testAnUnknownStatusIsRefused(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $path = '/admin/orders/'.$this->orderOf(AppFixtures::OTHER_CUSTOMER_EMAIL)->getReference().'/status';

        self::assertSame(['status'], self::invalidFields($this->api('PUT', $path, ['status' => 'lost'])));
    }

    public function testACustomerIsBannedThenAllowedAgain(): void
    {
        $path = '/admin/users/'.$this->findUser(AppFixtures::CUSTOMER_EMAIL)->getId().'/ban';
        $this->login(AppFixtures::ADMIN_EMAIL);
        self::assertTrue($this->api('POST', $path)['banned']);
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        self::assertResponseStatusCodeSame(401);

        $this->login(AppFixtures::ADMIN_EMAIL);
        self::assertFalse($this->api('DELETE', $path)['banned']);
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        self::assertResponseIsSuccessful();
    }

    public function testAnAdministratorCannotBeBanned(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $this->api('POST', '/admin/users/'.$this->findUser(AppFixtures::ADMIN_EMAIL)->getId().'/ban');

        self::assertResponseStatusCodeSame(409);
    }

    public function testTheCustomerListHidesPasswords(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $users = $this->api('GET', '/admin/users?search=julien');

        self::assertSame([AppFixtures::CUSTOMER_EMAIL], array_column($users, 'email'));
        self::assertStringNotContainsStringIgnoringCase('password', (string) json_encode($users));
    }

    public function testTheShopReadsAndAnswersAMessage(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $conversation = $this->api('GET', '/admin/conversations')[0];
        self::assertSame(1, $conversation['unreadCount']);
        self::assertSame('Julien Martin', $conversation['contactName']);
        self::assertTrue($conversation['hasAccount']);
        // The list stays light: the messages are only in the detail.
        self::assertArrayNotHasKey('messages', $conversation);
        $path = '/admin/conversations/'.$conversation['id'];

        self::assertSame(0, $this->api('POST', "$path/read")['unreadCount']);
        $answer = $this->api('POST', "$path/messages", ['content' => 'Avec plaisir.']);
        self::assertResponseStatusCodeSame(201);
        self::assertTrue($answer['messages'][2]['fromShop']);

        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $thread = $this->api('GET', '/me/conversations/'.$conversation['id']);
        self::assertSame('Avec plaisir.', $thread['messages'][2]['content']);
    }

    public function testTheShopManagesTheCareTips(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $form = ['title' => 'Engrais', 'content' => 'Une fois par mois au printemps.', 'icon' => 'leaf', 'position' => 7];
        $tip = $this->api('POST', '/admin/care_tips', $form);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Engrais doux', $this->api('PUT', '/admin/care_tips/'.$tip['id'], ['title' => 'Engrais doux'] + $form)['title']);
        self::assertCount(7, $this->api('GET', '/care_tips'));

        $this->api('DELETE', '/admin/care_tips/'.$tip['id']);
        self::assertResponseStatusCodeSame(204);
        self::assertCount(6, $this->api('GET', '/care_tips'));

        self::assertEqualsCanonicalizing(
            ['title', 'icon', 'position'],
            self::invalidFields($this->api('POST', '/admin/care_tips', ['title' => '', 'icon' => 'skull', 'position' => -1] + $form)),
        );
    }

    public function testOnlyAdministratorsEnterTheBackOffice(): void
    {
        $reference = $this->orderOf(AppFixtures::CUSTOMER_EMAIL)->getReference();
        $user = $this->findUser(AppFixtures::OTHER_CUSTOMER_EMAIL)->getId();
        $tip = $this->entityManager()->getRepository(CareTip::class)->findOneBy([])?->getId();
        $conversation = $this->entityManager()->getRepository(Conversation::class)->findOneBy([])?->getId();
        $requests = [
            ['GET', '/admin/orders'], ['GET', "/admin/orders/$reference"], ['PUT', "/admin/orders/$reference/status"],
            ['GET', '/admin/users'], ['POST', "/admin/users/$user/ban"], ['DELETE', "/admin/users/$user/ban"],
            ['GET', '/admin/conversations'], ['GET', "/admin/conversations/$conversation"],
            ['POST', "/admin/conversations/$conversation/messages"], ['POST', "/admin/conversations/$conversation/read"],
            ['POST', '/admin/care_tips'], ['PUT', "/admin/care_tips/$tip"], ['DELETE', "/admin/care_tips/$tip"],
        ];
        foreach (['' => 401, AppFixtures::CUSTOMER_EMAIL => 403] as $email => $expected) {
            if ('' !== $email) {
                $this->login($email);
            }
            foreach ($requests as [$method, $path]) {
                $this->api($method, $path, ['status' => 'delivered']);
                self::assertResponseStatusCodeSame($expected, "$email $method $path");
            }
        }
    }

    private function orderOf(string $email): Order
    {
        $order = $this->entityManager()->getRepository(Order::class)->findOneBy(['user' => $this->findUser($email)]);
        self::assertInstanceOf(Order::class, $order);

        return $order;
    }
}
