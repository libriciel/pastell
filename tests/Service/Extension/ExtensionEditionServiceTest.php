<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Extension;

use ConflictException;
use Exception;
use NotFoundException;
use Pastell\Service\Extension\ExtensionEditionService;
use Pastell\Service\Extension\ExtensionInfoService;
use PastellTestCase;
use UnrecoverableException;

final class ExtensionEditionServiceTest extends PastellTestCase
{
    private const EXTENSION_PATH = PASTELL_PATH . '/test/PHPUnit/fixtures/extensions/extension-test';

    private function getExtensionEditionService(): ExtensionEditionService
    {
        return $this->getObjectInstancier()->getInstance(ExtensionEditionService::class);
    }

    private function getExtensionInfoService(): ExtensionInfoService
    {
        return $this->getObjectInstancier()->getInstance(ExtensionInfoService::class);
    }

    /**
     * @throws Exception
     */
    public function testCreate(): void
    {
        $extensionEditionResult = $this->getExtensionEditionService()->create(self::EXTENSION_PATH);

        self::assertSame('glaneur', $extensionEditionResult->extension_info['id']);
        self::assertSame(
            self::EXTENSION_PATH,
            $this->getExtensionInfoService()->getInfo($extensionEditionResult->id_extension)['path']
        );
    }

    /**
     * @throws Exception
     */
    public function testCreatePathNotFound(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le chemin « /foo/bar » n'existe pas sur le système de fichier");
        $this->getExtensionEditionService()->create('/foo/bar');
    }

    /**
     * @throws Exception
     */
    public function testUpdate(): void
    {
        $this->getExtensionEditionService()->update(1, self::EXTENSION_PATH);
        $this->getExtensionEditionService()->update(1, self::EXTENSION_PATH);
        self::assertSame(self::EXTENSION_PATH, $this->getExtensionInfoService()->getInfo(1)['path']);
    }

    /**
     * @throws Exception
     */
    public function testUpdateAlreadyExists(): void
    {
        $this->getExtensionEditionService()->create(self::EXTENSION_PATH);
        $this->expectException(ConflictException::class);
        $this->expectExceptionMessage("L'extension #glaneur est déja présente");
        $this->getExtensionEditionService()->update(1, self::EXTENSION_PATH);
    }

    /**
     * @throws Exception
     */
    public function testUpdateNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Extension #42 non trouvée');
        $this->getExtensionEditionService()->update(42, self::EXTENSION_PATH);
    }

    /**
     * @throws NotFoundException
     */
    public function testDelete(): void
    {
        $this->getExtensionEditionService()->delete(1);
        self::assertFalse($this->getExtensionInfoService()->exists(1));
    }

    public function testDeleteNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getExtensionEditionService()->delete(42);
    }
}
