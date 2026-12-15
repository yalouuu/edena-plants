<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\Conversation;

final class ContactTest extends ApiTestCase
{
    private const array FORM = [
        'name' => 'Alex Petit',
        'email' => 'alex@edena.test',
        'subject' => 'Livraison en Belgique',
        'message' => 'Bonjour, livrez-vous à Bruxelles ?',
    ];

    public function testAVisitorCanWriteToTheShop(): void
    {
        $this->api('POST', '/contact', self::FORM);

        self::assertResponseStatusCodeSame(204);
        $conversation = $this->conversation('Livraison en Belgique');
        self::assertSame('alex@edena.test', $conversation->getContactEmail());
        self::assertNull($conversation->getUser());
        self::assertSame(self::FORM['message'], $conversation->getMessages()->first() ? $conversation->getMessages()->first()->getContent() : null);
    }

    public function testACustomerCannotWriteUnderAnotherName(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $this->api('POST', '/contact', self::FORM);

        $conversation = $this->conversation('Livraison en Belgique');
        self::assertSame('Julien Martin', $conversation->getContactName());
        self::assertSame(AppFixtures::CUSTOMER_EMAIL, $conversation->getContactEmail());
        self::assertSame(AppFixtures::CUSTOMER_EMAIL, $conversation->getUser()?->getEmail());
    }

    public function testInvalidFormsAreRefused(): void
    {
        $response = $this->api('POST', '/contact', ['name' => '', 'email' => 'no', 'subject' => '', 'message' => 'court']);

        self::assertEqualsCanonicalizing(['name', 'email', 'subject', 'message'], self::invalidFields($response));
    }

    public function testRobotsAreIgnoredWithoutKnowingIt(): void
    {
        $before = $this->entityManager()->getRepository(Conversation::class)->count();
        $this->api('POST', '/contact', ['website' => 'https://spam.test'] + self::FORM);

        self::assertResponseStatusCodeSame(204);
        self::assertSame($before, $this->entityManager()->getRepository(Conversation::class)->count());
    }

    public function testTheNumberOfMessagesIsLimited(): void
    {
        for ($count = 0; $count < 5; ++$count) {
            $this->api('POST', '/contact', self::FORM);
            self::assertResponseStatusCodeSame(204);
        }

        $this->api('POST', '/contact', self::FORM);

        self::assertResponseStatusCodeSame(429);
    }

    public function testACustomerReadsAndAnswersTheirConversations(): void
    {
        $this->login(AppFixtures::CUSTOMER_EMAIL);
        $conversations = $this->api('GET', '/me/conversations');
        self::assertCount(1, $conversations);
        $path = '/me/conversations/'.$conversations[0]['id'];
        self::assertSame([false, true], array_column($this->api('GET', $path)['messages'], 'fromShop'));

        $answer = $this->api('POST', "$path/messages", ['content' => 'Merci beaucoup !', 'fromShop' => true]);

        self::assertResponseStatusCodeSame(201);
        self::assertCount(3, $answer['messages']);
        self::assertSame('Merci beaucoup !', $answer['messages'][2]['content']);
        // Pretending to be the shop has no effect.
        self::assertFalse($answer['messages'][2]['fromShop']);
    }

    public function testAConversationIsPrivate(): void
    {
        $path = '/me/conversations/'.$this->conversation('Question sur l’arrosage')->getId();
        $this->login(AppFixtures::OTHER_CUSTOMER_EMAIL);

        self::assertSame([], $this->api('GET', '/me/conversations'));
        $this->api('GET', $path);
        self::assertResponseStatusCodeSame(404);
        $this->api('POST', "$path/messages", ['content' => 'Intrusion']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testAnEmptyAnswerIsRefused(): void
    {
        $path = '/me/conversations/'.$this->conversation('Question sur l’arrosage')->getId();
        $this->login(AppFixtures::CUSTOMER_EMAIL);

        self::assertSame(['content'], self::invalidFields($this->api('POST', "$path/messages", ['content' => '  '])));
    }

    private function conversation(string $subject): Conversation
    {
        $conversation = $this->entityManager()->getRepository(Conversation::class)->findOneBy(['subject' => $subject]);
        self::assertInstanceOf(Conversation::class, $conversation);

        return $conversation;
    }
}
