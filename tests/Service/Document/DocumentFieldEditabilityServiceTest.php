<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Document;

use ActionChange;
use ForbiddenException;
use NotFoundException;
use Pastell\Service\Document\DocumentFieldEditabilityService;
use PastellTestCase;

final class DocumentFieldEditabilityServiceTest extends PastellTestCase
{
    private function getDocumentFieldEditabilityService(): DocumentFieldEditabilityService
    {
        return $this->getObjectInstancier()->getInstance(DocumentFieldEditabilityService::class);
    }

    private function createDocumentWithLastAction(string $action): string
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];
        $this->getObjectInstancier()->getInstance(ActionChange::class)
            ->addAction($id_d, self::ID_E_COL, 0, $action, 'test');
        return $id_d;
    }

    public function testCreatedDocumentEditable(): void
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];

        $this->getDocumentFieldEditabilityService()->checkFieldIsEditable(self::ID_E_COL, $id_d, 'arrete');

        $this->expectNotToPerformAssertions();
    }

    public function testEditableContentField(): void
    {
        $id_d = $this->createDocumentWithLastAction('recu-iparapheur');

        $this->getDocumentFieldEditabilityService()->checkFieldIsEditable(self::ID_E_COL, $id_d, 'classification');

        $this->expectNotToPerformAssertions();
    }

    public function testFieldNotEditable(): void
    {
        $id_d = $this->createDocumentWithLastAction('recu-iparapheur');

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("Le contenu de arrete n'est pas éditable");
        $this->getDocumentFieldEditabilityService()->checkFieldIsEditable(self::ID_E_COL, $id_d, 'arrete');
    }

    public function testDocumentNotEditable(): void
    {
        $id_d = $this->createDocumentWithLastAction('termine');

        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage("Ce document n'est pas modifiable");
        $this->getDocumentFieldEditabilityService()->checkFieldIsEditable(self::ID_E_COL, $id_d, 'arrete');
    }

    public function testUnknownDocument(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Le document inexistant n'existe pas");
        $this->getDocumentFieldEditabilityService()->checkFieldIsEditable(self::ID_E_COL, 'inexistant', 'arrete');
    }
}
