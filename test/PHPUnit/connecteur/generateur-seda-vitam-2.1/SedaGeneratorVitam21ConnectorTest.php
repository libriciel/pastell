<?php

declare(strict_types=1);

use Pastell\Seda\Message\SedaMessageBuilder;
use Pastell\Seda\Message\VitamSedaMessageBuilder;
use Pastell\Tests\Connector\AbstractSedaGeneratorConnectorTestCase;

final class SedaGeneratorVitam21ConnectorTest extends AbstractSedaGeneratorConnectorTestCase
{
    public function getSedaMessageBuilder(): SedaMessageBuilder
    {
        return new VitamSedaMessageBuilder(
            $this->getTmpFolder(),
            $this->getPastellMetadataService()
        );
    }

    public function getSedaConnectorId(): string
    {
        return 'generateur-seda-vitam-2.1';
    }

    public function getExpectedCallDirectory(): string
    {
        return __DIR__ . '/seda-test-cases';
    }

    public function testFileNameWithPathIsReplacedByDigest(): void
    {
        $archive_path = $this->generateArchiveWithDocumentFileName('../../data/config/zz.php');

        $names = [];
        foreach (new RecursiveIteratorIterator(new PharData($archive_path)) as $file) {
            $names[] = $file->getPathname();
        }
        self::assertNotEmpty($names);
        foreach ($names as $name) {
            self::assertStringNotContainsString('..', $name);
            self::assertStringNotContainsString('zz.php', $name);
        }
    }
}
