<?php

namespace Pastell\Tests\Client\IparapheurV5;

use Pastell\Client\IparapheurV5\ZipContent;
use PHPUnit\Framework\Attributes\DataProvider;
use TmpFolder;
use UnrecoverableException;

class ZipContentTest extends \PastellTestCase
{
    public function testExtractCorruptedZip(): void
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        $corruptedZipPath = $tmp_folder . '/corrupted.zip';
        \file_put_contents($corruptedZipPath, "ceci n'est pas une archive zip valide");

        $zipContent = new ZipContent();

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Impossible d'ouvrir le fichier zip");
        $zipContent->extract($corruptedZipPath, $tmp_folder);
    }

    public function testExtract()
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        $zipContent = new ZipContent();
        $zipContentModel = $zipContent->extract(__DIR__ . "/fixtures/response.zip", $tmp_folder);
        $all_dir = scandir($tmp_folder);
        self::assertContains('Documents principaux', $all_dir);
        self::assertContains('TEST 1_bordereau.pdf', $all_dir);
        self::assertContains('i_Parapheur_internal_premis.xml', $all_dir);
        self::assertEquals('TEST 1', $zipContentModel->name);
        self::assertEquals('60124458-8687-11ed-b28f-0242c0a8b013', $zipContentModel->id);
        self::assertFileEquals(
            __DIR__ . "/fixtures/i_Parapheur_internal_premis.xml",
            $tmp_folder . "/" . $zipContentModel->premisFile
        );
        self::assertFileExists(
            $tmp_folder . "/" . $zipContentModel->bordereau
        );
        self::assertFileExists(
            $tmp_folder . "/" . $zipContentModel->documentPrincipaux[0]
        );
    }

    public static function invalidFilenameProvider(): iterable
    {
        yield 'parent directory' => ['../escaped.php'];
        yield 'subdirectory' => ['sub/escaped.php'];
        yield 'backslash' => ['..\\escaped.php'];
        yield 'dot dot' => ['..'];
    }

    #[DataProvider('invalidFilenameProvider')]
    public function testExtractRejectsFilenameOutsideExtractionFolder(string $filename): void
    {
        $base = (new TmpFolder())->create();
        $extractionFolder = $base . '/extraction';
        \mkdir($extractionFolder);
        $zipPath = $base . '/response.zip';
        $this->buildZip($zipPath, [
            ZipContent::PREMIS_FILENAME => $this->getPremis([$filename]),
            'escaped.php' => '<?php // remote content',
            'Documents principaux/placeholder' => '',
            'poc_bordereau.pdf' => '',
        ]);

        try {
            (new ZipContent())->extract($zipPath, $extractionFolder);
            self::fail('An invalid file name must be rejected');
        } catch (UnrecoverableException $e) {
            self::assertStringContainsString('Nom de fichier invalide', $e->getMessage());
        }
        self::assertFileDoesNotExist($base . '/escaped.php');
        self::assertFileExists($extractionFolder . '/escaped.php');
    }

    /**
     * Two chained renames used to move a file from the archive to an arbitrary directory
     * ($root/data/config stands for /data/config, $root/tmp/random for /tmp/<random>).
     */
    public function testExtractDoesNotMoveFilesToArbitraryDirectory(): void
    {
        $root = (new TmpFolder())->create();
        \mkdir($root . '/data/config', 0777, true);
        \mkdir($root . '/tmp/random', 0777, true);
        $zipPath = $root . '/response.zip';
        $this->buildZip($zipPath, [
            ZipContent::PREMIS_FILENAME => $this->getPremis(['../data', '../../data/config/zz.php']),
            'data/config/zz.php' => '<?php // remote content',
            'Documents principaux/placeholder' => '',
        ]);

        try {
            (new ZipContent())->extract($zipPath, $root . '/tmp/random');
        } catch (UnrecoverableException) {
        }
        self::assertFileDoesNotExist($root . '/tmp/data');
        self::assertFileDoesNotExist($root . '/data/config/zz.php');
    }

    public function testExtractWithoutBordereauDoesNotMoveFiles(): void
    {
        $tmp_folder = (new TmpFolder())->create();
        $zipPath = $tmp_folder . '/response.zip';
        $this->buildZip($zipPath, [
            ZipContent::PREMIS_FILENAME => $this->getPremis(['document.pdf']),
            'Documents principaux/document.pdf' => '%PDF',
        ]);

        try {
            (new ZipContent())->extract($zipPath, $tmp_folder);
            self::fail('An archive without bordereau must be rejected');
        } catch (UnrecoverableException $e) {
            self::assertSame("Aucun fichier bordereau trouvé dans l'archive", $e->getMessage());
        }
        self::assertFileExists($tmp_folder . '/Documents principaux/document.pdf');
        self::assertFileDoesNotExist($tmp_folder . '/document.pdf');
    }

    private function buildZip(string $zipPath, array $entries): void
    {
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
    }

    private function getPremis(array $mainDocumentNames): string
    {
        $files = '';
        foreach ($mainDocumentNames as $i => $name) {
            $name = \htmlspecialchars($name, ENT_XML1);
            $files .= <<<XML
  <object xsi:type="file">
    <objectIdentifier>
      <objectIdentifierType>documentId</objectIdentifierType>
      <objectIdentifierValue>doc-$i</objectIdentifierValue>
    </objectIdentifier>
    <significantProperties>
      <significantPropertiesType>i_Parapheur_reserved_mainDocument</significantPropertiesType>
      <significantPropertiesValue>true</significantPropertiesValue>
    </significantProperties>
    <originalName>$name</originalName>
  </object>

XML;
        }
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<premis xmlns="http://www.loc.gov/premis/v3" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" version="3.0">
  <object xsi:type="intellectualEntity">
    <objectIdentifier>
      <objectIdentifierType>folderId</objectIdentifierType>
      <objectIdentifierValue>folder</objectIdentifierValue>
    </objectIdentifier>
    <originalName>folder</originalName>
  </object>
$files</premis>
XML;
    }
}
