<?php

declare(strict_types=1);

use Pastell\Service\Journal\JournalEntryService;
use PHPUnit\Framework\Attributes\DataProvider;

class JournalControlerTest extends ControlerTestCase
{
    private const XSS = "'><script>alert(1)</script>";

    private JournalControler $journalControler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->journalControler = $this->getControlerInstance(JournalControler::class);
    }

    private function addEntry(int $id_e = self::ID_E_COL, string $id_d = ''): int
    {
        $journalEntryService = $this->getObjectInstancier()->getInstance(JournalEntryService::class);
        $journalEntryService->setId(self::ID_U_ADMIN);
        return (int)$journalEntryService->add(JournalEventType::TEST, $id_e, $id_d, 'test', 'message de test');
    }

    private function runAction(string $action, array $get_info): string
    {
        $this->setGetInfo($get_info);
        ob_start();
        try {
            $this->journalControler->_beforeAction();
            $this->journalControler->$action();
        } finally {
            $output = (string)ob_get_clean();
        }
        return $output;
    }

    public function testIndex(): void
    {
        $id_j = $this->addEntry();
        $this->runAction('indexAction', ['id_e' => self::ID_E_COL, 'id_u' => self::ID_U_ADMIN]);

        $view_parameter = $this->journalControler->getViewParameter();
        self::assertSame('Journal des événements - Bourg-en-Bresse - admin', $view_parameter['page_title']);
        self::assertEquals($id_j, $view_parameter['all'][0]['id_j']);
        self::assertSame('Test', $view_parameter['all'][0]['type_string']);
    }

    public function testIndexSingleEntity(): void
    {
        $this->authenticateNewUserWithPermission(['journal:lecture']);
        $this->runAction('indexAction', []);
        self::assertSame(self::ID_E_COL, $this->journalControler->getViewParameterByKey('id_e'));
    }

    public function testIndexWithoutDroit(): void
    {
        $this->authenticateNewUserWithPermission(['entite:lecture']);
        $this->expectException(LastMessageException::class);
        $this->runAction('indexAction', []);
    }

    public function testIndexHidesForeignInfo(): void
    {
        $id_d = $this->createDocument('test', self::ID_E_SERVICE)['id_d'];
        $this->getObjectInstancier()->getInstance(DocumentSQL::class)->setTitre($id_d, 'Titre secret');
        $this->authenticateNewUserWithPermission(['journal:lecture']);
        self::getSQLQuery()->query('DELETE FROM journal');

        $this->runAction(
            'indexAction',
            ['id_e' => self::ID_E_COL, 'id_u' => self::ID_U_ADMIN, 'id_d' => $id_d]
        );
        self::assertSame(
            'Journal des événements - Bourg-en-Bresse',
            $this->journalControler->getViewParameterByKey('page_title')
        );
    }

    public function testIndexMenuType(): void
    {
        $id_d = $this->createDocument('test')['id_d'];
        $this->addEntry(self::ID_E_COL, $id_d);
        $this->runAction('indexAction', ['id_e' => self::ID_E_COL, 'id_d' => $id_d]);
        self::assertSame('test', $this->journalControler->getViewParameterByKey('type_e_menu'));
    }

    #[DataProvider('foreignTypeProvider')]
    public function testIndexHidesForeignType(array $get_info): void
    {
        $id_d = $this->createDocument('test', self::ID_E_SERVICE)['id_d'];
        $this->addEntry(self::ID_E_SERVICE, $id_d);
        $this->authenticateNewUserWithPermission(['journal:lecture']);
        $this->runAction('indexAction', $get_info + ['id_d' => $id_d]);
        self::assertSame('', $this->journalControler->getViewParameterByKey('type_e_menu'));
    }

    public static function foreignTypeProvider(): iterable
    {
        yield 'other entity' => [['id_e' => self::ID_E_COL]];
        yield 'no entity' => [[]];
    }

    public function testExport(): void
    {
        $this->addEntry();
        $output = $this->runAction('exportAction', ['id_e' => self::ID_E_COL, 'id_u' => self::ID_U_ADMIN]);
        self::assertMatchesRegularExpression('#<th>Utilisateur</th>\s*<td>admin</td>#', $output);
    }

    public function testExportHidesForeignUser(): void
    {
        $this->authenticateNewUserWithPermission(['journal:lecture']);
        self::getSQLQuery()->query('DELETE FROM journal');
        $output = $this->runAction('exportAction', ['id_e' => self::ID_E_COL, 'id_u' => self::ID_U_ADMIN]);
        self::assertMatchesRegularExpression('#<th>Utilisateur</th>\s*<td>1</td>#', $output);
    }

    public function testExportEscapesType(): void
    {
        $output = $this->runAction('exportAction', ['id_e' => self::ID_E_COL, 'type' => self::XSS]);
        self::assertStringNotContainsString(self::XSS, $output);
    }

    public function testDetail(): void
    {
        $this->runAction('detailAction', ['id_j' => $this->addEntry(), 'id_e' => self::ID_E_COL]);

        $view_parameter = $this->journalControler->getViewParameter();
        self::assertSame('Test', $view_parameter['info']['type_string']);
        self::assertFalse($view_parameter['preuve_is_ok']);
        self::assertStringContainsString('Verification: FAILED', $view_parameter['preuve_error']);
    }

    public function testDetailEscapesType(): void
    {
        $output = $this->runAction(
            'detailAction',
            ['id_j' => $this->addEntry(), 'id_e' => self::ID_E_COL, 'type' => self::XSS]
        );
        self::assertStringNotContainsString(self::XSS, $output);
    }

    public function testDetailNotFound(): void
    {
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Événement introuvable');
        $this->runAction('detailAction', ['id_j' => 999999]);
    }

    public function testDetailForeignEntry(): void
    {
        $id_j = $this->addEntry();
        $this->authenticateNewUserWithPermission(['journal:lecture'], self::ID_E_SERVICE);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Vous n'avez pas les droits nécessaires (1:journal:lecture)");
        $this->runAction('detailAction', ['id_j' => $id_j]);
    }

    public function testDetailForeignEntity(): void
    {
        $id_j = $this->addEntry(self::ID_E_SERVICE);
        $this->authenticateNewUserWithPermission(['journal:lecture'], self::ID_E_SERVICE);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Vous n'avez pas les droits nécessaires (1:journal:lecture)");
        $this->runAction('detailAction', ['id_j' => $id_j, 'id_e' => self::ID_E_COL]);
    }

    public function testDoExport(): void
    {
        $this->addEntry();
        $this->setPostInfo([
            'id_e' => self::ID_E_COL,
            'date_debut' => date('d/m/Y'),
            'date_fin' => date('d/m/Y'),
            'en_tete_colonne' => 'on',
        ]);
        $this->expectOutputRegex('#id_journal,type,id_entite.*message de test#s');
        $this->journalControler->doExportAction();
    }

    public function testMessage(): void
    {
        $output = $this->runAction('messageAction', ['id_j' => $this->addEntry()]);
        self::assertStringContainsString('filename=preuve.txt', $output);
        self::assertStringContainsString('message de test', $output);
    }

    public function testPreuve(): void
    {
        $output = $this->runAction('preuveAction', ['id_j' => $this->addEntry()]);
        self::assertStringContainsString('filename=preuve.tsa', $output);
    }

    public function testMessageNotFound(): void
    {
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Événement introuvable');
        $this->runAction('messageAction', ['id_j' => 999999]);
    }
}
