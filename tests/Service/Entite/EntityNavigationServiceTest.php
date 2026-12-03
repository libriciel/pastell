<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Entite;

use Pastell\Service\Entite\EntityNavigationService;
use Pastell\Service\Entite\RootEntity;
use PastellTestCase;

final class EntityNavigationServiceTest extends PastellTestCase
{
    private function getEntityNavigationService(): EntityNavigationService
    {
        return $this->getObjectInstancier()->getInstance(EntityNavigationService::class);
    }

    public function testRootNavigation(): void
    {
        $navigation = $this->getEntityNavigationService()->getNavigation(self::ID_U_ADMIN, RootEntity::ID_E);
        self::assertCount(1, $navigation);
        self::assertTrue($navigation[0]['is_root']);
        self::assertTrue($navigation[0]['is_last']);
        self::assertSame('Bourg-en-Bresse', $navigation[0]['children'][0]['denomination']);
    }

    public function testSubEntityNavigation(): void
    {
        $navigation = $this->getEntityNavigationService()->getNavigation(self::ID_U_ADMIN, self::ID_E_SERVICE);
        self::assertCount(3, $navigation);
        self::assertFalse($navigation[0]['is_last']);
        self::assertSame('Bourg-en-Bresse', $navigation[1]['name']);
        self::assertTrue($navigation[1]['has_children']);
        self::assertSame('CCAS', $navigation[2]['name']);
        self::assertTrue($navigation[2]['is_last']);
    }

    public function testNavigationWithoutRight(): void
    {
        self::assertSame([], $this->getEntityNavigationService()->getNavigation(999, RootEntity::ID_E));
    }
}
