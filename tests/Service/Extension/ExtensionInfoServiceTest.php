<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Extension;

use Exception;
use ExtensionLoader;
use NotFoundException;
use Pastell\Service\Extension\ExtensionInfoService;
use PastellTestCase;

final class ExtensionInfoServiceTest extends PastellTestCase
{
    private const EXTENSION_PATH = PASTELL_PATH . '/test/PHPUnit/fixtures/extensions/extension-test';

    private function getExtensionInfoService(): ExtensionInfoService
    {
        return $this->getObjectInstancier()->getInstance(ExtensionInfoService::class);
    }

    /**
     * @throws Exception
     */
    public function testGetAll(): void
    {
        self::assertSame([1, 2], array_keys($this->getExtensionInfoService()->getAll()));
    }

    public function testExists(): void
    {
        self::assertTrue($this->getExtensionInfoService()->exists(1));
        self::assertFalse($this->getExtensionInfoService()->exists(42));
    }

    /**
     * @throws Exception
     */
    public function testGetInfoNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'extension #42 n'existe pas.");
        $this->getExtensionInfoService()->getInfo(42);
    }

    /**
     * @throws Exception
     */
    public function testGetInfoWithDescriptions(): void
    {
        $extension_ids = $this->getObjectInstancier()
            ->getInstance(ExtensionLoader::class)
            ->loadExtension([self::EXTENSION_PATH]);

        $extension_info = $this->getExtensionInfoService()
            ->getInfoWithDescriptions((int)$extension_ids[self::EXTENSION_PATH]);

        self::assertSame('Glaneur', $extension_info['nom']);
        self::assertSame(['connecteur-test' => null], $extension_info['connecteur_description']);
        self::assertSame(['module-test' => null], $extension_info['flux_description']);
    }
}
