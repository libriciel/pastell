<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Mailsec;

use DocumentEmailSQL;
use Exception;
use Mailsec\Exception\InvalidKeyException;
use Mailsec\Exception\MissingPasswordException;
use Mailsec\Exception\UnavailableMailException;
use MailsecTestTrait;
use NotFoundException;
use Pastell\Service\Mailsec\MailsecAccessService;
use PastellTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class MailsecAccessServiceTest extends PastellTestCase
{
    use MailsecTestTrait;

    private const PASSWORD = 'secret';

    private function getMailsecAccessService(): MailsecAccessService
    {
        return $this->getObjectInstancier()->getInstance(MailsecAccessService::class);
    }

    private function createRequest(): Request
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        return $request;
    }

    /**
     * @throws NotFoundException
     */
    private function setPassword(string $id_d): void
    {
        $this->getDonneesFormulaireFactory()->get($id_d)->setData('password', self::PASSWORD);
    }

    /**
     * @throws Exception
     */
    public function testGetMailsecInfo(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');

        $mailSecInfo = $this->getMailsecAccessService()->getMailsecInfo($mail_info['key'], $this->createRequest());

        self::assertSame($mail_info['id_d'], $mailSecInfo->id_d);
        self::assertSame(self::ID_E_COL, $mailSecInfo->id_e);
        self::assertSame('Bourg-en-Bresse', $mailSecInfo->denomination_entite);
        self::assertSame('test@libriciel.fr', $mailSecInfo->email);
        self::assertSame('mailsec-destinataire', $mailSecInfo->flux_destinataire);
        self::assertFalse($mailSecInfo->has_flux_reponse);
        self::assertNotEmpty($mailSecInfo->fieldDataList);
        self::assertSame(
            '%PDF-fake',
            $mailSecInfo->donneesFormulaire->getFileContent('accuse_notification')
        );
        self::assertSame(
            1,
            $this->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($mail_info['key'])['lu']
        );
    }

    /**
     * @throws Exception
     */
    public function testInfoWithResponse(): void
    {
        $mail_info = $this->createMailSec('mailsec-bidir', 'envoi-mail');

        $mailSecInfo = $this->getMailsecAccessService()->getMailsecInfo($mail_info['key'], $this->createRequest());

        self::assertTrue($mailSecInfo->has_flux_reponse);
        self::assertSame('mailsec-bidir-reponse', $mailSecInfo->flux_reponse);
        self::assertFalse($mailSecInfo->has_reponse);
    }

    /**
     * @throws Exception
     */
    public function testInvalidKey(): void
    {
        $this->expectException(InvalidKeyException::class);
        $this->getMailsecAccessService()->getMailsecInfo('unknown', $this->createRequest());
    }

    /**
     * @throws Exception
     */
    public function testUnavailableMail(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $this->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->setNotReceived($mail_info['id_d']);

        $this->expectException(UnavailableMailException::class);
        $this->getMailsecAccessService()->getMailsecInfo($mail_info['key'], $this->createRequest());
    }

    /**
     * @throws Exception
     */
    public function testMissingPassword(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $this->setPassword($mail_info['id_d']);

        $this->expectException(MissingPasswordException::class);
        $this->getMailsecAccessService()->getMailsecInfo($mail_info['key'], $this->createRequest());
    }

    /**
     * @throws Exception
     */
    public function testWithoutPasswordCheck(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $this->setPassword($mail_info['id_d']);

        $mailSecInfo = $this->getMailsecAccessService()
            ->getMailsecInfo($mail_info['key'], $this->createRequest(), false);

        self::assertSame($mail_info['id_d'], $mailSecInfo->id_d);
    }

    /**
     * @throws Exception
     */
    public function testPasswordGranted(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $this->setPassword($mail_info['id_d']);
        $request = $this->createRequest();
        $request->getSession()->set("consult_ok_{$mail_info['key']}_{$request->getClientIp()}", true);

        $mailSecInfo = $this->getMailsecAccessService()->getMailsecInfo($mail_info['key'], $request);

        self::assertSame($mail_info['id_d'], $mailSecInfo->id_d);
    }

    /**
     * @throws Exception
     */
    public function testPeekKeepsMailUnread(): void
    {
        $mail_info = $this->createMailSec('mailsec-bidir', 'envoi-mail');

        $mailSecInfo = $this->getMailsecAccessService()->peekMailsecInfo($mail_info['key'], $this->createRequest());

        self::assertSame($mail_info['id_d'], $mailSecInfo->id_d);
        self::assertTrue($mailSecInfo->has_flux_reponse);
        self::assertSame(
            0,
            $this->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($mail_info['key'])['lu']
        );
    }

    /**
     * @throws Exception
     */
    public function testPeekMissingPassword(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $this->setPassword($mail_info['id_d']);

        $this->expectException(MissingPasswordException::class);
        $this->getMailsecAccessService()->peekMailsecInfo($mail_info['key'], $this->createRequest());
    }

    /**
     * @throws Exception
     */
    public function testVerifyPassword(): void
    {
        $mail_info = $this->createMailSec('mailsec', 'envoi');
        $this->setPassword($mail_info['id_d']);

        self::assertTrue($this->getMailsecAccessService()->verifyPassword($mail_info['key'], self::PASSWORD));
        self::assertFalse($this->getMailsecAccessService()->verifyPassword($mail_info['key'], 'wrong'));
    }

    /**
     * @throws Exception
     */
    public function testVerifyPasswordInvalidKey(): void
    {
        $this->expectException(InvalidKeyException::class);
        $this->getMailsecAccessService()->verifyPassword('unknown', self::PASSWORD);
    }
}
