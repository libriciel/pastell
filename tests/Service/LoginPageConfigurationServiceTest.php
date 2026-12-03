<?php

declare(strict_types=1);

namespace Pastell\Tests\Service;

use Pastell\Service\LoginPageConfigurationService;
use PastellTestCase;
use UnrecoverableException;

final class LoginPageConfigurationServiceTest extends PastellTestCase
{
    private function getLoginPageConfigurationService(): LoginPageConfigurationService
    {
        return $this->getObjectInstancier()->getInstance(LoginPageConfigurationService::class);
    }

    private function writeConfiguration(string $configuration): void
    {
        file_put_contents(
            $this->getObjectInstancier()->getInstance('loginPageConfigurationLocation'),
            $configuration
        );
    }

    public function testWithoutConfigurationFile(): void
    {
        self::assertSame('', $this->getLoginPageConfigurationService()->getConfiguration());
    }

    public function testWithValidConfiguration(): void
    {
        $this->writeConfiguration(' {"title": "<b>Bienvenue</b>"} ');
        $configuration = $this->getLoginPageConfigurationService()->getConfiguration();
        self::assertSame(['title' => '<b>Bienvenue</b>'], json_decode($configuration, true));
        self::assertStringNotContainsString('<', $configuration);
    }

    /**
     * @throws UnrecoverableException
     */
    public function testSave(): void
    {
        $this->getLoginPageConfigurationService()->save('{"title": "Bienvenue"}');
        self::assertSame('{"title":"Bienvenue"}', $this->getLoginPageConfigurationService()->getConfiguration());
    }

    /**
     * @throws UnrecoverableException
     */
    public function testSaveInvalidJson(): void
    {
        $this->writeConfiguration('{"title": "Bienvenue"}');
        $this->expectException(UnrecoverableException::class);
        try {
            $this->getLoginPageConfigurationService()->save('not json');
        } finally {
            self::assertSame('{"title":"Bienvenue"}', $this->getLoginPageConfigurationService()->getConfiguration());
        }
    }

    public function testWithInvalidConfiguration(): void
    {
        $this->writeConfiguration('not json');
        self::assertSame('', $this->getLoginPageConfigurationService()->getConfiguration());
    }
}
