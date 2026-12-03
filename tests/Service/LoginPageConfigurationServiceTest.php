<?php

declare(strict_types=1);

namespace Pastell\Tests\Service;

use Pastell\Service\LoginPageConfigurationService;
use PastellTestCase;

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

    public function testSave(): void
    {
        self::assertTrue($this->getLoginPageConfigurationService()->save('{"title": "Bienvenue"}'));
        self::assertSame('{"title":"Bienvenue"}', $this->getLoginPageConfigurationService()->getConfiguration());
    }

    public function testWithInvalidConfiguration(): void
    {
        $this->writeConfiguration('not json');
        self::assertSame('', $this->getLoginPageConfigurationService()->getConfiguration());
    }
}
