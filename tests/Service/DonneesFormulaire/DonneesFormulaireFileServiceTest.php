<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\DonneesFormulaire;

use Pastell\Service\DonneesFormulaire\DonneesFormulaireFileService;
use PastellTestCase;
use TmpFolder;
use UnrecoverableException;
use ZipArchive;

final class DonneesFormulaireFileServiceTest extends PastellTestCase
{
    private const FIXTURE_PATH = __DIR__ . '/../../../test/PHPUnit/fixtures/vide.pdf';

    private function getDonneesFormulaireFileService(): DonneesFormulaireFileService
    {
        return $this->getObjectInstancier()->getInstance(DonneesFormulaireFileService::class);
    }

    public function testAddFileToDocument(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $onChangeActionResultList = $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'fichier',
            'a.pdf',
            self::FIXTURE_PATH
        );
        $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'fichier',
            'b.pdf',
            self::FIXTURE_PATH
        );

        self::assertSame(['a.pdf', 'b.pdf'], $this->getDonneesFormulaireFactory()->get($id_d)->get('fichier'));
        self::assertSame([], $onChangeActionResultList);
    }

    public function testAddFileUnknownField(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->expectException(UnrecoverableException::class);
        $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'inexistant',
            'a.pdf',
            self::FIXTURE_PATH
        );
    }

    public function testAddFileWrongField(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le champ `nom` n'est pas un champ fichier");
        $this->getDonneesFormulaireFileService()->addFileToDocument(
            self::ID_E_COL,
            self::ID_U_ADMIN,
            $id_d,
            'nom',
            'a.pdf',
            self::FIXTURE_PATH
        );
    }

    public function testAddFileToConnecteur(): void
    {
        $id_ce = (int) $this->createConnector('s2low', 'S2low')['id_ce'];

        $onChangeActionResultList = $this->getDonneesFormulaireFileService()->addFileToConnecteur(
            self::ID_U_ADMIN,
            $id_ce,
            'user_certificat',
            'cert.p12',
            self::FIXTURE_PATH
        );

        self::assertSame(
            ['cert.p12'],
            $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire($id_ce)->get('user_certificat')
        );
        self::assertCount(1, $onChangeActionResultList);
    }

    public function testCreateArchiveDuplicateNames(): void
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        // ZipArchive does not work with the emulated workspace
        $this->getObjectInstancier()->setInstance('workspacePath', $tmp_folder);

        try {
            $id_d = $this->createDocument('test')['id_d'];
            $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
            $donneesFormulaire->addFileFromCopy('fichier', 'a.pdf', self::FIXTURE_PATH, 0);
            $donneesFormulaire->addFileFromCopy('fichier', 'a.pdf', self::FIXTURE_PATH, 1);
            $donneesFormulaire->addFileFromCopy('fichier', 'a.pdf', self::FIXTURE_PATH, 2);

            $this->getDonneesFormulaireFileService()->createArchive($donneesFormulaire, 'fichier', "$tmp_folder/a.zip");
            $zipArchive = new ZipArchive();
            $zipArchive->open("$tmp_folder/a.zip");
            self::assertSame(
                ['a.pdf', 'a_2.pdf', 'a_3.pdf'],
                [$zipArchive->getNameIndex(0), $zipArchive->getNameIndex(1), $zipArchive->getNameIndex(2)]
            );
            $zipArchive->close();
        } finally {
            $tmpFolder->delete($tmp_folder);
        }
    }

    public function testSendArchive(): void
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        $this->getObjectInstancier()->setInstance('workspacePath', $tmp_folder);

        try {
            $id_d = $this->createDocument('test')['id_d'];
            $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
            $donneesFormulaire->addFileFromCopy('fichier', 'a.pdf', self::FIXTURE_PATH, 0);

            $this->expectOutputRegex('#filename=fichier-' . self::ID_E_COL . "-$id_d-fichier.zip#");
            $this->getDonneesFormulaireFileService()->sendArchive($donneesFormulaire, self::ID_E_COL, $id_d, 'fichier');
        } finally {
            $tmpFolder->delete($tmp_folder);
        }
    }
}
