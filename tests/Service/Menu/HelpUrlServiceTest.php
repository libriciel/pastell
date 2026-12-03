<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Menu;

use Pastell\Service\Menu\HelpUrlService;
use PastellTestCase;

final class HelpUrlServiceTest extends PastellTestCase
{
    private function getHelpUrlService(): HelpUrlService
    {
        return $this->getObjectInstancier()->getInstance(HelpUrlService::class);
    }

    public function testWithoutConnector(): void
    {
        self::assertSame('', $this->getHelpUrlService()->getHelpUrl());
    }

    public function testWithConnector(): void
    {
        $id_ce = $this->createConnector('help-url', "URL d'aide", 0)['id_ce'];
        $this->configureConnector($id_ce, ['help_url' => 'https://example.invalid/aide'], 0);
        $this->associateGlobalConnector((int)$id_ce);
        self::assertSame('https://example.invalid/aide', $this->getHelpUrlService()->getHelpUrl());
    }
}
