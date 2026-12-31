<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Document;

use Exception;
use NotFoundException;
use Pastell\Service\Document\DocumentDetailService;
use Pastell\Service\Document\DocumentEmailRecipientType;
use Pastell\Service\Document\DocumentEmailService;
use PastellTestCase;

final class DocumentDetailServiceTest extends PastellTestCase
{
    private DocumentDetailService $documentDetailService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->documentDetailService = $this->getObjectInstancier()->getInstance(DocumentDetailService::class);
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testGetDetail(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $this->getDonneesFormulaireFactory()->get($id_d)->setData('test1', 'foo');

        $document_detail = $this->documentDetailService->getDetail(self::ID_E_COL, self::ID_U_ADMIN, $id_d);

        self::assertSame('test', $document_detail['info']['type']);
        self::assertSame('foo', $document_detail['data']['test1']);
        self::assertContains('modification', $document_detail['action_possible']);
        self::assertSame('creation', $document_detail['last_action']['action']);
        self::assertArrayNotHasKey('email_info', $document_detail);
        self::assertArrayNotHasKey('email_reponse', $document_detail);
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testDetailHidesEmailKey(): void
    {
        $id_d = $this->createDocument('mailsec-bidir')['id_d'];
        $this->getObjectInstancier()->getInstance(DocumentEmailService::class)
            ->addRecipient($id_d, 'johndoe@example.invalid', DocumentEmailRecipientType::TO);

        $document_detail = $this->documentDetailService->getDetail(self::ID_E_COL, self::ID_U_ADMIN, $id_d);

        self::assertSame('johndoe@example.invalid', $document_detail['email_info'][0]['email']);
        self::assertArrayNotHasKey('key', $document_detail['email_info'][0]);
    }

    /**
     * @throws NotFoundException
     */
    public function testGetValidationError(): void
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];

        self::assertNotNull($this->documentDetailService->getValidationError($id_d));
    }
}
