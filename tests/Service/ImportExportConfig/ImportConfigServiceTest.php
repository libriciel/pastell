<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\ImportExportConfig;

use Exception;
use Pastell\Service\Crypto;
use Pastell\Service\Entite\EntityHierarchyService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\ImportExportConfig\ExportConfigService;
use Pastell\Service\ImportExportConfig\ImportConfigService;
use PastellTestCase;
use UnrecoverableException;

final class ImportConfigServiceTest extends PastellTestCase
{
    private const PASSWORD = 'secret-password';

    /**
     * @throws Exception
     */
    private function getEncryptedContent(array $exported_data): string
    {
        return $this->getObjectInstancier()->getInstance(Crypto::class)
            ->encrypt(json_encode($exported_data, JSON_THROW_ON_ERROR), self::PASSWORD);
    }

    /**
     * @throws Exception
     */
    public function testImportEncrypted(): void
    {
        $encrypted_content = $this->getEncryptedContent([
            ExportConfigService::ENTITY_INFO => [
                'id_e' => 42,
                'denomination' => 'Métropolis',
                'siren' => '677203002',
                'type' => 'collectivite',
            ],
        ]);

        $this->getObjectInstancier()->getInstance(ImportConfigService::class)
            ->importEncrypted($encrypted_content, self::PASSWORD, RootEntity::ID_E);

        $children = $this->getObjectInstancier()->getInstance(EntityHierarchyService::class)
            ->getChildren(RootEntity::ID_E);
        self::assertSame('Métropolis', end($children)['denomination']);
    }

    /**
     * @throws Exception
     */
    public function testImportWrongPassword(): void
    {
        $encrypted_content = $this->getEncryptedContent([]);

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Le mot de passe est incorrect');
        $this->getObjectInstancier()->getInstance(ImportConfigService::class)
            ->importEncrypted($encrypted_content, 'wrong-password', RootEntity::ID_E);
    }

    /**
     * @throws Exception
     */
    public function testImportInvalidFile(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le fichier d'import est incorrect");
        $this->getObjectInstancier()->getInstance(ImportConfigService::class)
            ->importEncrypted('not encrypted', self::PASSWORD, RootEntity::ID_E);
    }
}
