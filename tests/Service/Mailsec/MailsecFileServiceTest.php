<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Mailsec;

use DonneesFormulaireException;
use Exception;
use MailSecInfo;
use NotFoundException;
use Pastell\Service\Mailsec\MailsecFileService;
use PastellTestCase;
use TmpFolder;
use UnrecoverableException;

final class MailsecFileServiceTest extends PastellTestCase
{
    private function getMailsecFileService(): MailsecFileService
    {
        return $this->getObjectInstancier()->getInstance(MailsecFileService::class);
    }

    /**
     * @throws Exception
     */
    private function createMailSecInfo(): MailSecInfo
    {
        $mailSecInfo = new MailSecInfo();
        $mailSecInfo->id_e = self::ID_E_COL;
        $mailSecInfo->id_d = $this->createDocument('test')['id_d'];
        $mailSecInfo->email = 'johndoe@example.invalid';
        $mailSecInfo->donneesFormulaire = $this->getDonneesFormulaireFactory()->get($mailSecInfo->id_d);
        $mailSecInfo->id_d_reponse = $this->createDocument('test')['id_d'];
        $mailSecInfo->donneesFormulaireReponse = $this->getDonneesFormulaireFactory()->get($mailSecInfo->id_d_reponse);
        return $mailSecInfo;
    }

    public function testFieldExposed(): void
    {
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($this->createDocument('test')['id_d']);

        self::assertTrue($this->getMailsecFileService()->isFieldExposed($donneesFormulaire, 'fichier_simple'));
        self::assertFalse($this->getMailsecFileService()->isFieldExposed($donneesFormulaire, 'unknown'));
        self::assertFalse($this->getMailsecFileService()->isFieldExposed($donneesFormulaire, ''));
        self::assertFalse($this->getMailsecFileService()->isFieldExposed(null, 'fichier_simple'));
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testGetFileToDownload(): void
    {
        $mailSecInfo = $this->createMailSecInfo();
        $mailSecInfo->donneesFormulaire->addFileFromData('fichier_simple', 'foo.txt', 'bar');

        $documentFile = $this->getMailsecFileService()->getFileToDownload($mailSecInfo, 'fichier_simple', 0, false);

        self::assertSame('foo.txt', $documentFile->name);
        self::assertSame('bar', file_get_contents($documentFile->path));
        self::assertSame('text/plain', $documentFile->content_type);
        self::assertSame(
            'johndoe@example.invalid a consulté le fichier foo.txt',
            $this->getJournalSQL()->getAll()[0]['message']
        );
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testDownloadResponseFile(): void
    {
        $mailSecInfo = $this->createMailSecInfo();
        $mailSecInfo->donneesFormulaireReponse->addFileFromData('fichier_simple', 'reply.txt', 'baz');

        $documentFile = $this->getMailsecFileService()->getFileToDownload($mailSecInfo, 'fichier_simple', 0, true);

        self::assertSame('reply.txt', $documentFile->name);
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testDownloadMissingFile(): void
    {
        $mailSecInfo = $this->createMailSecInfo();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Ce fichier n'existe pas");
        $this->getMailsecFileService()->getFileToDownload($mailSecInfo, 'fichier_simple', 0, false);
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testDownloadUnexposedField(): void
    {
        $mailSecInfo = $this->createMailSecInfo();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Ce fichier n'existe pas");
        $this->getMailsecFileService()->getFileToDownload($mailSecInfo, 'unknown', 0, false);
    }

    /**
     * @throws NotFoundException
     * @throws DonneesFormulaireException
     * @throws Exception
     */
    public function testDeleteResponseFile(): void
    {
        $mailSecInfo = $this->createMailSecInfo();
        $mailSecInfo->donneesFormulaireReponse->addFileFromData('fichier_simple', 'reply.txt', 'baz');

        $this->getMailsecFileService()->deleteResponseFile($mailSecInfo, 'fichier_simple', 0);

        self::assertFalse(
            $this->getDonneesFormulaireFactory()->get($mailSecInfo->id_d_reponse)->get('fichier_simple')
        );
    }

    /**
     * @throws NotFoundException
     * @throws DonneesFormulaireException
     * @throws Exception
     */
    public function testDeleteUnexposedResponseFile(): void
    {
        $mailSecInfo = $this->createMailSecInfo();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Ce fichier n'existe pas");
        $this->getMailsecFileService()->deleteResponseFile($mailSecInfo, 'unknown', 0);
    }

    /**
     * @throws Exception
     */
    public function testSendResponseArchive(): void
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        // ZipArchive does not work with the emulated workspace
        $this->getObjectInstancier()->setInstance('workspacePath', $tmp_folder);

        try {
            $mailSecInfo = $this->createMailSecInfo();
            $mailSecInfo->donneesFormulaireReponse->addFileFromData('fichier', 'reply.txt', 'baz');

            $this->expectOutputRegex(
                \sprintf('#filename=fichier-%s-%s-fichier.zip#', self::ID_E_COL, $mailSecInfo->id_d_reponse)
            );
            $this->getMailsecFileService()->sendArchive($mailSecInfo, 'fichier', true);
        } finally {
            $tmpFolder->delete($tmp_folder);
        }
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testSendUnexposedArchive(): void
    {
        $mailSecInfo = $this->createMailSecInfo();

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Ce fichier n'existe pas");
        $this->getMailsecFileService()->sendArchive($mailSecInfo, 'unknown', false);
    }
}
