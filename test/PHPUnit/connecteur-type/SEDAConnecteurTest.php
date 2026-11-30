<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;

class SEDAConnecteurTest extends PastellTestCase
{
    private TmpFolder $tmpFolder;
    private string $workDir;
    private string $archiveFolder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpFolder = new TmpFolder();
        $this->workDir = $this->tmpFolder->create();
        $this->archiveFolder = $this->tmpFolder->create();
    }

    protected function tearDown(): void
    {
        $this->tmpFolder->delete($this->workDir);
        $this->tmpFolder->delete($this->archiveFolder);
        parent::tearDown();
    }

    private function getSEDAConnecteur(): SEDAConnecteur
    {
        return new class (60) extends SEDAConnecteur {
            public function setConnecteurConfig(DonneesFormulaire $donneesFormulaire)
            {
            }

            public function getBordereau(FluxData $fluxData): string
            {
                return '';
            }

            public function validateBordereau(string $bordereau): bool
            {
                return true;
            }

            public function getLastValidationError(): array
            {
                return [];
            }

            public function generateArchive(FluxData $fluxData, string $archive_path): void
            {
            }
        };
    }

    private function getFluxData(array $filenames): FluxDataTest
    {
        $sourceFile = $this->workDir . '/source.php';
        file_put_contents($sourceFile, '<?php // document content');
        $fluxData = new FluxDataTest([]);
        foreach ($filenames as $filename) {
            $fluxData->setFileList('file', $filename, $sourceFile);
        }
        return $fluxData;
    }

    public static function invalidFilenameProvider(): iterable
    {
        yield 'parent directory' => ['../escaped.php'];
        yield 'parent directory in the middle' => ['dossier/../../escaped.php'];
        yield 'absolute path' => ['/tmp/escaped.php'];
        yield 'empty name' => [''];
    }

    #[DataProvider('invalidFilenameProvider')]
    public function testGenerateArchiveRejectsFilenameOutsideArchiveFolder(string $filename): void
    {
        try {
            $this->getSEDAConnecteur()->generateArchiveThrow(
                $this->getFluxData([$filename]),
                $this->workDir . '/archive.tar.gz',
                $this->archiveFolder
            );
            self::fail('A file name going outside the archive folder must be rejected');
        } catch (UnrecoverableException $e) {
            self::assertStringContainsString("Nom de fichier invalide pour l'archive", $e->getMessage());
        }
        self::assertFileDoesNotExist(dirname($this->archiveFolder) . '/escaped.php');
        self::assertFileDoesNotExist($this->workDir . '/archive.tar.gz');
    }

    /**
     * The chain of the audit report: enough ".." to reach "/", then an absolute directory.
     */
    public function testGenerateArchiveDoesNotWriteToArbitraryDirectory(): void
    {
        $target = $this->workDir . '/config';
        mkdir($target);
        $filename = str_repeat('../', 20) . ltrim($target, '/') . '/zz.php';

        try {
            $this->getSEDAConnecteur()->generateArchiveThrow(
                $this->getFluxData([$filename]),
                $this->workDir . '/archive.tar.gz',
                $this->archiveFolder
            );
        } catch (UnrecoverableException) {
        }
        self::assertFileDoesNotExist($target . '/zz.php');
    }

    public function testGenerateArchiveKeepsSubdirectories(): void
    {
        $archivePath = $this->workDir . '/archive.tar.gz';
        $this->getSEDAConnecteur()->generateArchiveThrow(
            $this->getFluxData(['dossier/sous-dossier/annexe.pdf', 'acte.pdf', 'nom..avec..points.pdf']),
            $archivePath,
            $this->archiveFolder
        );

        exec(sprintf('tar -tzf %s', escapeshellarg($archivePath)), $entries);
        self::assertContains('dossier/sous-dossier/annexe.pdf', $entries);
        self::assertContains('acte.pdf', $entries);
        self::assertContains('nom..avec..points.pdf', $entries);
    }
}
