<?php

declare(strict_types=1);

namespace Pastell\Tests\Command\Module;

use Pastell\Command\Module\Reindex;
use PastellTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ReindexCommandTest extends PastellTestCase
{
    private CommandTester $tester;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tester = new CommandTester($this->getObjectInstancier()->getInstance(Reindex::class));
    }

    public function testOk(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $this->getInternalAPI()->patch("entite/1/document/$id_d", ['nom' => 'foo']);
        $this->getSQLQuery()->query('DELETE FROM document_index');
        self::assertEmpty($this->getInternalAPI()->get('entite/1/document?type=test&nom=foo'));

        $code = $this->tester->execute([
            'type_de_document' => 'test',
            'champ_a_reindexer' => 'nom',
            'offset' => '0',
            'limit' => '50',
        ]);

        self::assertSame(Command::SUCCESS, $code);
        $out = $this->tester->getDisplay();
        self::assertStringContainsString('Nombre de documents : 1', $out);
        self::assertStringContainsString("Réindexation du document  ($id_d)", $out);
        self::assertStringContainsString("Réindexation lancée. Type='test', Champ='nom', Offset=0, Limit=50", $out);
        self::assertSame($id_d, $this->getInternalAPI()->get('entite/1/document?type=test&nom=foo')[0]['id_d']);
    }

    public function testFail(): void
    {
        $code = $this->tester->execute([
            'type_de_document' => 'flux-demo',
            'champ_a_reindexer' => 'champX',
        ]);

        self::assertSame(Command::FAILURE, $code);
        $out = $this->tester->getDisplay();
        self::assertStringContainsString('Erreur lors de la réindexation', $out);
        self::assertStringContainsString('Le type de dossier flux-demo', $out);
    }
}
