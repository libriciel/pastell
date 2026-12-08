<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Mailsec;

use DocumentSQL;
use Exception;
use FileUploader;
use MailSecInfo;
use Pastell\Service\Mailsec\MailsecResponseService;
use PastellTestCase;
use Recuperateur;
use UnrecoverableException;

final class MailsecResponseServiceTest extends PastellTestCase
{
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
}
