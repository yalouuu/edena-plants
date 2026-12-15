<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class CreateAdminCommandTest extends KernelTestCase
{
    private CommandTester $command;

    protected function setUp(): void
    {
        $this->command = new CommandTester((new Application(self::bootKernel()))->find('app:create-admin'));
    }

    public function testItCreatesAnAdministrator(): void
    {
        $this->command->setInputs(['Motdepasse12!']);

        self::assertSame(Command::SUCCESS, $this->command->execute($this->arguments()));
        self::assertSame(['ROLE_ADMIN'], $this->findAdmin()?->getRoles());
        self::assertStringNotContainsString('Motdepasse12!', $this->command->getDisplay());
    }

    public function testItAppliesThePasswordPolicy(): void
    {
        $this->command->setInputs(['weak']);

        self::assertSame(Command::INVALID, $this->command->execute($this->arguments()));
        self::assertNull($this->findAdmin());
    }

    /** @return array<string, string> */
    private function arguments(): array
    {
        return ['email' => 'owner@edena.test', 'first-name' => 'Owner', 'last-name' => 'Edena'];
    }

    private function findAdmin(): ?User
    {
        return self::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(User::class)->findOneBy(['email' => 'owner@edena.test']);
    }
}
