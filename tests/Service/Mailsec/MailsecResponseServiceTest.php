<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Mailsec;

use DocumentEmailReponseSQL;
use DocumentSQL;
use Exception;
use FileUploader;
use Mailsec\Exception\NotEditableResponseException;
use MailSecInfo;
use MailsecTestTrait;
use Pastell\Service\Mailsec\MailsecAccessService;
use Pastell\Service\Mailsec\MailsecResponseService;
use PastellTestCase;
use Recuperateur;
use Symfony\Component\HttpFoundation\Request;
use UnrecoverableException;

final class MailsecResponseServiceTest extends PastellTestCase
{
    use MailsecTestTrait;

    private MailsecResponseService $mailsecResponseService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mailsecResponseService = $this->getObjectInstancier()->getInstance(MailsecResponseService::class);
    }

    /**
     * @throws Exception
     */
    private function createMailSecInfo(): MailSecInfo
    {
        $mailSecInfo = new MailSecInfo();
        $mailSecInfo->id_d_reponse = $this->createDocument('test')['id_d'];
        $mailSecInfo->donneesFormulaireReponse = $this->getDonneesFormulaireFactory()->get($mailSecInfo->id_d_reponse);
        return $mailSecInfo;
    }

    /**
     * @throws Exception
     */
    public function testSave(): void
    {
        $mailSecInfo = $this->createMailSecInfo();

        $this->mailsecResponseService->save(
            $mailSecInfo,
            new Recuperateur(['toto' => '42', 'test2' => 'bar']),
            new FileUploader()
        );

        self::assertSame(
            'bar',
            $this->getDonneesFormulaireFactory()->get($mailSecInfo->id_d_reponse)->get('test2')
        );
        self::assertSame(
            '42',
            $this->getObjectInstancier()->getInstance(DocumentSQL::class)->getInfo($mailSecInfo->id_d_reponse)['titre']
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testValidableResponse(): void
    {
        $mailSecInfo = $this->createMailSecInfo();
        $this->mailsecResponseService->save(
            $mailSecInfo,
            new Recuperateur(['toto' => '42', 'test2' => 'bar']),
            new FileUploader()
        );

        $this->expectNotToPerformAssertions();
        $this->mailsecResponseService->checkIsValidable($mailSecInfo);
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testNotValidableResponse(): void
    {
        $mailSecInfo = $this->createMailSecInfo();
        $this->mailsecResponseService->save(
            $mailSecInfo,
            new Recuperateur(['toto' => '42', 'test2' => '']),
            new FileUploader()
        );

        $this->expectException(UnrecoverableException::class);
        $this->mailsecResponseService->checkIsValidable($mailSecInfo);
    }

    /**
     * @throws Exception
     */
    private function createResponseMailSecInfo(): MailSecInfo
    {
        $mail_info = $this->createMailSec('mailsec-bidir', 'envoi-mail');
        $mailsecAccessService = $this->getObjectInstancier()->getInstance(MailsecAccessService::class);
        $mailSecInfo = $mailsecAccessService->peekMailsecInfo($mail_info['key'], new Request());
        $this->mailsecResponseService->createDocumentResponse($mailSecInfo);
        return $mailsecAccessService->peekMailsecInfo($mail_info['key'], new Request());
    }

    public function testResponseCanBeEdited(): void
    {
        $mailSecInfo = new MailSecInfo();
        $mailSecInfo->has_flux_reponse = true;
        $mailSecInfo->has_reponse = false;

        $this->expectNotToPerformAssertions();
        $this->mailsecResponseService->checkResponseCanBeEdited($mailSecInfo);
    }

    public function testAlreadyAnsweredNotEditable(): void
    {
        $mailSecInfo = new MailSecInfo();
        $mailSecInfo->has_flux_reponse = true;
        $mailSecInfo->has_reponse = true;

        $this->expectException(NotEditableResponseException::class);
        $this->mailsecResponseService->checkResponseCanBeEdited($mailSecInfo);
    }

    public function testNoResponseFluxNotEditable(): void
    {
        $mailSecInfo = new MailSecInfo();
        $mailSecInfo->has_flux_reponse = false;
        $mailSecInfo->has_reponse = false;

        $this->expectException(NotEditableResponseException::class);
        $this->mailsecResponseService->checkResponseCanBeEdited($mailSecInfo);
    }

    /**
     * @throws Exception
     */
    public function testCreateDocumentResponse(): void
    {
        $mail_info = $this->createMailSec('mailsec-bidir', 'envoi-mail');
        $mailSecInfo = $this->getObjectInstancier()
            ->getInstance(MailsecAccessService::class)
            ->peekMailsecInfo($mail_info['key'], new Request());

        $id_d_reponse = $this->mailsecResponseService->createDocumentResponse($mailSecInfo)->id_d_reponse;

        self::assertSame(
            'mailsec-bidir-reponse',
            $this->getObjectInstancier()->getInstance(DocumentSQL::class)->getInfo($id_d_reponse)['type']
        );
        self::assertSame(
            $id_d_reponse,
            $this->getObjectInstancier()->getInstance(DocumentEmailReponseSQL::class)
                ->getDocumentReponseId($mailSecInfo->id_de)
        );
        self::assertSame(
            $id_d_reponse,
            $this->mailsecResponseService->createDocumentResponse($mailSecInfo)->id_d_reponse
        );
    }

    /**
     * @throws Exception
     */
    public function testValidateResponse(): void
    {
        $mailSecInfo = $this->createResponseMailSecInfo();
        $this->mailsecResponseService->save(
            $mailSecInfo,
            new Recuperateur(['reponse' => 'The reply']),
            new FileUploader()
        );

        $this->mailsecResponseService->validateResponse($mailSecInfo);

        self::assertSame(
            1,
            $this->getObjectInstancier()->getInstance(DocumentEmailReponseSQL::class)
                ->getInfo($mailSecInfo->id_de)['has_reponse']
        );
        $this->assertLastDocumentAction('validation', $mailSecInfo->id_d_reponse);
        self::assertSame(
            \sprintf(
                'test@libriciel.fr a validé une réponse pour le document %s (id_de = %s)',
                $mailSecInfo->donneesFormulaireReponse->getTitre(),
                $mailSecInfo->id_de
            ),
            $this->getJournalSQL()->getAll()[0]['message']
        );
    }

    /**
     * @throws Exception
     */
    public function testValidateAnsweredResponse(): void
    {
        $mailSecInfo = $this->createResponseMailSecInfo();
        $mailSecInfo->has_reponse = true;

        $this->expectException(NotEditableResponseException::class);
        $this->mailsecResponseService->validateResponse($mailSecInfo);
    }
}
