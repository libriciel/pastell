<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Document;

use DocumentActionSQL;
use DocumentEntiteSQL;
use DocumentSQL;
use Pastell\Service\Document\DocumentEntiteService;
use PastellTestCase;
use SQLQuery;

final class DocumentEntiteServiceTest extends PastellTestCase
{
    private const ID_D = 'id-d-test';
    private const TYPE = 'document-type-test';

    private DocumentEntiteService $documentEntiteService;
    private DocumentEntiteSQL $documentEntiteSQL;

    protected function setUp(): void
    {
        parent::setUp();
        $this->getObjectInstancier()->getInstance(DocumentSQL::class)->save(self::ID_D, self::TYPE);
        $this->documentEntiteSQL = $this->getObjectInstancier()->getInstance(DocumentEntiteSQL::class);
        $this->documentEntiteService = $this->getObjectInstancier()->getInstance(DocumentEntiteService::class);
    }

    public function testGetEntiteId(): void
    {
        static::assertNull($this->documentEntiteService->getEntiteId(self::ID_D));
        $this->documentEntiteSQL->insert(self::ID_D, self::ID_E_COL, 'editeur');
        static::assertSame(self::ID_E_COL, $this->documentEntiteService->getEntiteId(self::ID_D));
    }

    public function testCountDocuments(): void
    {
        $this->documentEntiteSQL->insert(self::ID_D, self::ID_E_COL, 'editeur');
        static::assertSame(1, $this->documentEntiteService->countDocuments(self::ID_E_COL));
        static::assertSame(1, $this->documentEntiteService->countDocuments(self::ID_E_COL, self::TYPE));
        static::assertSame(0, $this->documentEntiteService->countDocuments(self::ID_E_COL, 'other'));
    }

    public function testCountDocumentLinks(): void
    {
        static::assertSame(0, $this->documentEntiteService->countDocumentLinks(self::ID_E_COL));
        $this->documentEntiteSQL->insert(self::ID_D, self::ID_E_COL, 'editeur');
        $this->getObjectInstancier()->getInstance(SQLQuery::class)->query(
            'DELETE FROM document WHERE id_d = ?',
            self::ID_D
        );
        static::assertSame(0, $this->documentEntiteService->countDocuments(self::ID_E_COL));
        static::assertSame(1, $this->documentEntiteService->countDocumentLinks(self::ID_E_COL));
    }

    public function testGetDocumentsOlderThan(): void
    {
        $this->documentEntiteSQL->insert(self::ID_D, self::ID_E_COL, 'editeur');
        $this->documentEntiteService->updateLastAction(self::ID_E_COL, self::ID_D, 'creation', date('Y-m-d H:i:s'));
        static::assertCount(
            1,
            $this->documentEntiteService->getDocumentsWithLastActionOlderThan(0, self::TYPE, self::ID_E_COL)
        );
        static::assertEmpty(
            $this->documentEntiteService->getDocumentsWithLastActionOlderThan(1, self::TYPE, self::ID_E_COL)
        );
    }

    public function testDocumentsLastActionOlder(): void
    {
        $this->documentEntiteSQL->insert(self::ID_D, self::ID_E_COL, 'editeur');
        $this->documentEntiteService->updateLastAction(self::ID_E_COL, self::ID_D, 'creation', date('Y-m-d H:i:s'));
        static::assertCount(
            1,
            $this->documentEntiteService->getDocumentsByLastActionOlderThan(self::ID_E_COL, self::TYPE, 'creation', 0)
        );
        static::assertEmpty(
            $this->documentEntiteService->getDocumentsByLastActionOlderThan(self::ID_E_COL, self::TYPE, 'creation', 1)
        );
    }

    public function testDocumentsThroughActionOlder(): void
    {
        $this->documentEntiteSQL->insert(self::ID_D, self::ID_E_COL, 'editeur');
        $this->getObjectInstancier()->getInstance(DocumentActionSQL::class)
            ->add(self::ID_D, self::ID_E_COL, 1, 'creation');
        static::assertCount(
            1,
            $this->documentEntiteService->getDocumentsThroughActionOlderThan(self::ID_E_COL, self::TYPE, 'creation', 0)
        );
        static::assertEmpty(
            $this->documentEntiteService->getDocumentsThroughActionOlderThan(self::ID_E_COL, self::TYPE, 'creation', 1)
        );
    }

    public function testGetActions(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $action_list = $this->documentEntiteService->getActions(self::ID_E_COL, $id_d);
        static::assertCount(1, $action_list);
        static::assertSame('creation', $action_list[0]['action']);
    }

    public function testGetLastActionInfo(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        self::assertSame(
            'creation',
            $this->documentEntiteService->getLastActionInfo(self::ID_E_COL, $id_d)['action']
        );
        self::assertNull($this->documentEntiteService->getLastActionInfo(self::ID_E_COL, 'unknown'));
    }
}
