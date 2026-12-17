<?php

declare(strict_types=1);

namespace Pastell\Tests\Command\User;

use Pastell\Command\User\InvalidatePassword;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Utilisateur\PasswordInvalidationService;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UserPasswordService;
use Pastell\Service\Utilisateur\UserTokenService;
use PastellTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use UserTokenSQL;

final class InvalidatePasswordTest extends PastellTestCase
{
    private const PASSWORD = 'N3w-P@ssw0rd-N3w-P@ssw0rd';

    private CommandTester $commandTester;
    private UserPasswordService $userPasswordService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->commandTester = new CommandTester(new InvalidatePassword(
            $this->getObjectInstancier()->getInstance(PasswordInvalidationService::class),
            $this->getObjectInstancier()->getInstance(UserInfoService::class),
            $this->getObjectInstancier()->getInstance(EntityInfoService::class),
        ));
        $this->userPasswordService = $this->getObjectInstancier()->getInstance(UserPasswordService::class);
        $this->userPasswordService->setPassword(1, self::PASSWORD);
    }

    public function testInvalidateUser(): void
    {
        $this->commandTester->setInputs(['o']);
        $this->commandTester->execute(['--login' => 'admin']);

        $this->commandTester->assertCommandIsSuccessful();
        self::assertStringContainsString(
            "Le mot de passe de l'utilisateur admin a été invalidé",
            $this->commandTester->getDisplay()
        );
        self::assertFalse($this->userPasswordService->verifyPassword(1, self::PASSWORD));
    }

    public function testUnknownUser(): void
    {
        $this->commandTester->execute(['--login' => 'unknown']);

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertStringContainsString("L'utilisateur unknown n'existe pas", $this->commandTester->getDisplay());
    }

    public function testInvalidateEntity(): void
    {
        $this->commandTester->setInputs(['o']);
        $this->commandTester->execute(['--entity' => '0']);

        $this->commandTester->assertCommandIsSuccessful();
        self::assertStringContainsString(
            "2 mot(s) de passe invalidé(s) pour l'entité 0",
            $this->commandTester->getDisplay()
        );
        self::assertFalse($this->userPasswordService->verifyPassword(1, self::PASSWORD));
    }

    public function testUnknownEntity(): void
    {
        $this->commandTester->execute(['--entity' => '42']);

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertStringContainsString("L'entité 42 n'existe pas", $this->commandTester->getDisplay());
    }

    public function testInvalidateAll(): void
    {
        $this->commandTester->setInputs(['o']);
        $this->commandTester->execute(['--all' => true]);

        $this->commandTester->assertCommandIsSuccessful();
        self::assertStringContainsString('2 mot(s) de passe invalidé(s)', $this->commandTester->getDisplay());
        self::assertFalse($this->userPasswordService->verifyPassword(1, self::PASSWORD));
    }

    public function testNoConfirmation(): void
    {
        $this->commandTester->setInputs(['n']);
        $this->commandTester->execute(['--all' => true]);

        self::assertStringContainsString("Aucun mot de passe n'a été invalidé", $this->commandTester->getDisplay());
        self::assertTrue($this->userPasswordService->verifyPassword(1, self::PASSWORD));
    }

    public function testSeveralScopes(): void
    {
        $this->commandTester->execute(['--login' => 'admin', '--all' => true]);

        self::assertSame(Command::INVALID, $this->commandTester->getStatusCode());
    }

    public function testInvalidateEntityWithChildren(): void
    {
        $this->commandTester->setInputs(['o']);
        $this->commandTester->execute(['--entity' => '0', '--with-children' => true]);

        $this->commandTester->assertCommandIsSuccessful();
        self::assertStringContainsString('et de ses entités filles', $this->commandTester->getDisplay());
    }

    public function testWithChildrenWithoutEntity(): void
    {
        $this->commandTester->execute(['--all' => true, '--with-children' => true]);

        self::assertSame(Command::INVALID, $this->commandTester->getStatusCode());
    }

    public function testForce(): void
    {
        $this->commandTester->execute(['--login' => 'admin', '--force' => true], ['interactive' => false]);

        $this->commandTester->assertCommandIsSuccessful();
        self::assertFalse($this->userPasswordService->verifyPassword(1, self::PASSWORD));
    }

    public function testNonInteractiveWithoutForce(): void
    {
        $this->commandTester->execute(['--login' => 'admin'], ['interactive' => false]);

        self::assertSame(Command::INVALID, $this->commandTester->getStatusCode());
        self::assertTrue($this->userPasswordService->verifyPassword(1, self::PASSWORD));
    }

    public function testInvalidateWithTokens(): void
    {
        $this->getObjectInstancier()->getInstance(UserTokenService::class)->createToken(1, 'token');
        $this->commandTester->setInputs(['o']);
        $this->commandTester->execute(['--login' => 'admin', '--with-tokens' => true]);

        $this->commandTester->assertCommandIsSuccessful();
        self::assertStringContainsString('ainsi que les jetons API associés', $this->commandTester->getDisplay());
        self::assertEmpty($this->getObjectInstancier()->getInstance(UserTokenSQL::class)->getTokensOfUser(1));
    }
}
