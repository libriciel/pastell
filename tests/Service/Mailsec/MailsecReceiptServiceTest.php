<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Mailsec;

use DocumentEmailSQL;
use Exception;
use Libriciel\OfficeClients\Exception\ConnectionException;
use Libriciel\OfficeClients\Fusion\Type\PartType;
use Mailsec\Exception\InvalidKeyException;
use Mailsec\Exception\UnavailableMailException;
use Mailsec\OfficeClient;
use MailSecInfo;
use MailsecTestTrait;
use Pastell\Service\Mailsec\MailsecInfoBuilder;
use Pastell\Service\Mailsec\MailsecReceiptService;
use Pastell\Service\Mailsec\MailsecResponseService;
use PastellTestCase;

final class MailsecReceiptServiceTest extends PastellTestCase
{
    use MailsecTestTrait;

    private const SIMPLE_TEMPLATE = 'accuse_notification_simple_template.odt';
    private const RESPONSE_TEMPLATE = 'accuse_notification_reponse_template.odt';

    private function getMailsecReceiptService(OfficeClient $officeClient): MailsecReceiptService
    {
        $this->getObjectInstancier()->setInstance(OfficeClient::class, $officeClient);
        return $this->getObjectInstancier()->newInstance(MailsecReceiptService::class);
    }

    private function createOfficeClient(string $expected_template): OfficeClient
    {
        $officeClient = $this->createMock(OfficeClient::class);
        $officeClient->expects(self::once())
            ->method('fusion')
            ->with(self::stringEndsWith($expected_template), self::isInstanceOf(PartType::class))
            ->willReturn('odt-content');
        $officeClient->method('convertToPdf')->with('odt-content')->willReturn('%PDF-receipt');
        return $officeClient;
    }

    /**
     * @throws Exception
     */
    private function createMailSecInfo(string $key): MailSecInfo
    {
        $document_email_info = $this->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($key);
        $mailsecInfoBuilder = $this->getObjectInstancier()->getInstance(MailsecInfoBuilder::class);
        $mailSecInfo = $mailsecInfoBuilder->build($document_email_info);
        $mailsecInfoBuilder->refreshRecipientForm($mailSecInfo);
        return $mailSecInfo;
    }

    /**
     * @throws Exception
     */
    public function testGenerateReceipt(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $mailSecInfo = $this->createMailSecInfo($mail_info['key']);
        $mailSecInfo->donneesFormulaire->addFileFromData('document_attache', 'foo.txt', 'bar');

        $mailsecReceiptService = $this->getMailsecReceiptService($this->createOfficeClient(self::SIMPLE_TEMPLATE));

        self::assertSame('odt-content', $mailsecReceiptService->generateReceipt($mailSecInfo));
    }

    /**
     * @throws Exception
     */
    public function testGenerateReceiptWithResponse(): void
    {
        $mail_info = $this->createMailSec('mailsec-bidir', 'envoi-mail');
        $mailSecInfo = $this->createMailSecInfo($mail_info['key']);
        $this->getObjectInstancier()->getInstance(MailsecInfoBuilder::class)->setResponseInfo($mailSecInfo);
        $this->getObjectInstancier()->getInstance(MailsecResponseService::class)->createDocumentResponse($mailSecInfo);

        $mailsecReceiptService = $this->getMailsecReceiptService($this->createOfficeClient(self::RESPONSE_TEMPLATE));

        self::assertSame('odt-content', $mailsecReceiptService->generateReceipt($mailSecInfo));
    }

    /**
     * @throws Exception
     */
    public function testAddReceipt(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $mailSecInfo = $this->createMailSecInfo($mail_info['key']);

        $mailsecReceiptService = $this->getMailsecReceiptService($this->createOfficeClient(self::SIMPLE_TEMPLATE));

        self::assertTrue($mailsecReceiptService->addReceipt($mailSecInfo));
        self::assertSame('%PDF-receipt', $mailSecInfo->donneesFormulaire->getFileContent('accuse_notification'));
    }

    /**
     * @throws Exception
     */
    public function testAddReceiptOfficeUnreachable(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $mailSecInfo = $this->createMailSecInfo($mail_info['key']);
        $officeClient = $this->createMock(OfficeClient::class);
        $officeClient->method('fusion')->willThrowException(new ConnectionException());

        self::assertFalse($this->getMailsecReceiptService($officeClient)->addReceipt($mailSecInfo));
        self::assertSame('%PDF-fake', $mailSecInfo->donneesFormulaire->getFileContent('accuse_notification'));
    }

    /**
     * @throws Exception
     */
    public function testUpdateReceipt(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');

        $this->getMailsecReceiptService($this->createOfficeClient(self::SIMPLE_TEMPLATE))
            ->updateReceipt($mail_info['id_d']);

        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($mail_info['id_d']);
        self::assertSame('%PDF-receipt', $donneesFormulaire->getFileContent('accuse_notification'));
        self::assertTrue((bool) $donneesFormulaire->get('generated_receipt'));
    }

    /**
     * @throws Exception
     */
    public function testUpdateReceiptUnknownDocument(): void
    {
        $id_d = $this->createDocument('mailsec')['id_d'];

        $this->expectException(InvalidKeyException::class);
        $this->getObjectInstancier()->getInstance(MailsecReceiptService::class)->updateReceipt($id_d);
    }

    /**
     * @throws Exception
     */
    public function testUpdateReceiptUnavailableMail(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $this->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->setNotReceived($mail_info['id_d']);

        $this->expectException(UnavailableMailException::class);
        $this->getObjectInstancier()->getInstance(MailsecReceiptService::class)->updateReceipt($mail_info['id_d']);
    }
}
