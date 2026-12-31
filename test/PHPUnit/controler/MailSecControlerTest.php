<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use Pastell\Service\Entite\RootEntity;

class MailSecControlerTest extends ControlerTestCase
{
    public function testAnnuaire(): void
    {
        /** @var MailSecControler $mailSecControler */
        $mailSecControler = $this->getControlerInstance(MailSecControler::class);
        \ob_start();
        $mailSecControler->annuaireAction();
        \ob_end_clean();
        $view_parameter = $mailSecControler->getViewParameter();
        $this->assertEquals(0, $view_parameter['id_e']);
    }

    /**
     * @throws NotFoundException
     */
    public function testAnnuaireImport(): void
    {
        /** @var MailSecControler $mailsecController */
        $mailsecController = $this->getControlerInstance(MailSecControler::class);
        \ob_start();
        $mailsecController->importAction();
        \ob_end_clean();
        $view_parameter = $mailsecController->getViewParameter();

        $this->assertSame(0, $view_parameter['id_e']);
        $this->assertSame('Annuaire global', $view_parameter['infoEntite']['denomination']);
    }

    private function getMailSecControler(): MailSecControler
    {
        return $this->getControlerInstance(MailSecControler::class);
    }

    private function getAnnuaireRoleSQL(): AnnuaireRoleSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireRoleSQL::class);
    }

    /**
     * @throws LastErrorException
     */
    public function testAddGroupeRole(): void
    {
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_e_owner' => self::ID_E_COL, 'role' => 'admin']);

        try {
            $mailSecControler->addGroupeRoleAction();
        } catch (LastMessageException) {
            /** Nothing to do */
        }

        self::assertSame(
            'admin - Bourg-en-Bresse',
            $this->getAnnuaireRoleSQL()->getAll(self::ID_E_COL)[0]['nom']
        );
    }

    /**
     * @throws LastMessageException
     */
    public function testAddGroupeRoleEmpty(): void
    {
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_e_owner' => self::ID_E_COL, 'role' => '']);

        try {
            $mailSecControler->addGroupeRoleAction();
            self::fail('LastErrorException expected');
        } catch (LastErrorException $lastErrorException) {
            self::assertStringContainsString('Le rôle est obligatoire', $lastErrorException->getMessage());
        }
        self::assertSame([], $this->getAnnuaireRoleSQL()->getAll(self::ID_E_COL));
    }

    /**
     * @throws LastMessageException
     */
    public function testAddGroupeRoleInvalid(): void
    {
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_e_owner' => self::ID_E_COL, 'role' => ['admin']]);

        try {
            $mailSecControler->addGroupeRoleAction();
            self::fail('LastErrorException expected');
        } catch (LastErrorException $lastErrorException) {
            self::assertStringContainsString('Le rôle est obligatoire', $lastErrorException->getMessage());
        }
        self::assertSame([], $this->getAnnuaireRoleSQL()->getAll(self::ID_E_COL));
    }

    /**
     * @throws LastErrorException
     */
    public function testDeleteGroupeRole(): void
    {
        $id_r = $this->getAnnuaireRoleSQL()->add('admin - Bourg-en-Bresse', self::ID_E_COL, self::ID_E_COL, 'admin');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_r' => [$id_r], 'submit' => 'Supprimer']);

        try {
            $mailSecControler->operationGroupeRoleAction();
        } catch (LastMessageException) {
            /** Nothing to do */
        }

        self::assertFalse($this->getAnnuaireRoleSQL()->getInfo($id_r));
    }

    /**
     * @throws LastErrorException
     */
    public function testShareGroupeRole(): void
    {
        $id_r = $this->getAnnuaireRoleSQL()->add('admin - Bourg-en-Bresse', self::ID_E_COL, self::ID_E_COL, 'admin');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_r' => [$id_r], 'submit' => 'Partager']);

        try {
            $mailSecControler->operationGroupeRoleAction();
        } catch (LastMessageException) {
            /** Nothing to do */
        }

        self::assertSame(1, (int)$this->getAnnuaireRoleSQL()->getInfo($id_r)['partage']);
    }

    /**
     * @throws LastErrorException
     */
    public function testUnshareGroupeRole(): void
    {
        $id_r = $this->getAnnuaireRoleSQL()->add('admin - Bourg-en-Bresse', self::ID_E_COL, self::ID_E_COL, 'admin');
        $this->getAnnuaireRoleSQL()->partage($id_r);
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_r' => [$id_r], 'submit' => 'Ne plus partager']);

        try {
            $mailSecControler->operationGroupeRoleAction();
        } catch (LastMessageException) {
            /** Nothing to do */
        }

        self::assertSame(0, (int)$this->getAnnuaireRoleSQL()->getInfo($id_r)['partage']);
    }

    /**
     * @throws LastErrorException
     */
    public function testOperationUnknownGroupeRole(): void
    {
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_r' => [999], 'submit' => 'Supprimer']);

        $this->expectException(LastMessageException::class);
        $mailSecControler->operationGroupeRoleAction();
    }

    /**
     * @throws LastErrorException
     */
    public function testOperationRoleWithoutArray(): void
    {
        $id_r = $this->getAnnuaireRoleSQL()->add('admin - Bourg-en-Bresse', self::ID_E_COL, self::ID_E_COL, 'admin');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_r' => (string)$id_r, 'submit' => 'Supprimer']);

        try {
            $mailSecControler->operationGroupeRoleAction();
        } catch (LastMessageException) {
            /** Nothing to do */
        }

        self::assertNotFalse($this->getAnnuaireRoleSQL()->getInfo($id_r));
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function testContactAjaxArrayTerm(): void
    {
        $this->getAnnuaireRoleSQL()->add('admin - Bourg-en-Bresse', self::ID_E_COL, self::ID_E_COL, 'admin');
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'term' => ['admin'], 'mail-only' => 'false']);

        $this->expectOutputRegex('/role: \\\\"admin - Bourg-en-Bresse\\\\"/');
        $mailSecControler->getContactAjaxAction();
    }

    private function getAnnuaireSQL(): AnnuaireSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireSQL::class);
    }

    private function getAnnuaireGroupeSQL(): AnnuaireGroupeSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
    }

    private function createContactInGroupe(int $id_e, int $id_g): int
    {
        $id_a = $this->getAnnuaireSQL()->add($id_e, 'Alice', 'alice@example.invalid');
        $this->getAnnuaireGroupeSQL()->addToGroupe($id_g, $id_a);
        return $id_a;
    }

    /**
     * @throws LastMessageException
     */
    public function testDelGroupeOtherEntity(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $this->createContactInGroupe(self::ID_E_COL, $id_g);
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_SERVICE, 'id_g' => [$id_g]]);

        try {
            $mailSecControler->delGroupeAction();
            self::fail('LastErrorException expected');
        } catch (LastErrorException $lastErrorException) {
            self::assertStringContainsString("n'existent pas", $lastErrorException->getMessage());
        }
        self::assertSame(1, $this->getAnnuaireGroupeSQL()->getNbUtilisateur($id_g));
    }

    /**
     * @throws LastMessageException
     */
    public function testPartageGroupeOtherEntity(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_SERVICE, 'id_g' => $id_g]);

        try {
            $mailSecControler->partageGroupeAction();
            self::fail('LastErrorException expected');
        } catch (LastErrorException) {
            /** Nothing to do */
        }
        self::assertSame(0, (int)$this->getAnnuaireGroupeSQL()->getInfoById($id_g)['partage']);
    }

    /**
     * @throws LastErrorException
     */
    public function testPartageGroupe(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_g' => $id_g]);

        try {
            $mailSecControler->partageGroupeAction();
            self::fail('LastMessageException expected');
        } catch (LastMessageException $lastMessageException) {
            self::assertStringContainsString('maintenant partagé', $lastMessageException->getMessage());
        }
    }

    /**
     * @throws LastMessageException
     */
    public function testDelContactOtherGroupe(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $id_a = $this->createContactInGroupe(self::ID_E_COL, $id_g);
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_SERVICE, 'id_g' => $id_g, 'id_a' => [$id_a]]);

        try {
            $mailSecControler->delContactFromGroupeAction();
            self::fail('LastErrorException expected');
        } catch (LastErrorException) {
            /** Nothing to do */
        }
        self::assertSame(1, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g, $id_a));
    }

    /**
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testGroupeOtherEntity(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $this->createContactInGroupe(self::ID_E_COL, $id_g);
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_SERVICE, 'id_g' => $id_g]);

        $this->expectException(LastErrorException::class);
        $mailSecControler->groupeAction();
    }

    /**
     * @throws LastMessageException
     */
    public function testDeleteContactOtherEntity(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $id_a = $this->createContactInGroupe(self::ID_E_COL, $id_g);
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_SERVICE, 'id_a' => $id_a]);

        try {
            $mailSecControler->deleteAction();
            self::fail('LastErrorException expected');
        } catch (LastErrorException) {
            /** Nothing to do */
        }
        self::assertNotFalse($this->getAnnuaireSQL()->getInfo($id_a));
        self::assertSame(1, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g, $id_a));
    }

    /**
     * @throws LastErrorException
     */
    public function testDoEdit(): void
    {
        $id_g_old = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Ancien');
        $id_g_new = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Nouveau');
        $id_a = $this->createContactInGroupe(self::ID_E_COL, $id_g_old);
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo([
            'id_e' => self::ID_E_COL,
            'id_a' => $id_a,
            'description' => 'Bob',
            'email' => 'bob@example.invalid',
            'id_g' => [$id_g_new],
        ]);

        try {
            $mailSecControler->doEditAction();
            self::fail('LastMessageException expected');
        } catch (LastMessageException) {
            /** Nothing to do */
        }
        self::assertSame('bob@example.invalid', $this->getAnnuaireSQL()->getInfo($id_a)['email']);
        self::assertSame(0, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g_old, $id_a));
        self::assertSame(1, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g_new, $id_a));
    }

    /**
     * @throws LastMessageException
     */
    public function testDoEditOtherGroupe(): void
    {
        $id_g_other = $this->getAnnuaireGroupeSQL()->add(self::ID_E_SERVICE, 'Autre');
        $id_a = $this->getAnnuaireSQL()->add(self::ID_E_COL, 'Alice', 'alice@example.invalid');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo([
            'id_e' => self::ID_E_COL,
            'id_a' => $id_a,
            'description' => 'Bob',
            'email' => 'bob@example.invalid',
            'id_g' => [$id_g_other],
        ]);

        try {
            $mailSecControler->doEditAction();
            self::fail('LastErrorException expected');
        } catch (LastErrorException) {
            /** Nothing to do */
        }
        self::assertSame(0, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g_other, $id_a));
        self::assertSame('alice@example.invalid', $this->getAnnuaireSQL()->getInfo($id_a)['email']);
    }

    /**
     * @throws LastMessageException
     */
    public function testDoEditOtherEntity(): void
    {
        $id_a = $this->getAnnuaireSQL()->add(self::ID_E_COL, 'Alice', 'alice@example.invalid');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo([
            'id_e' => self::ID_E_SERVICE,
            'id_a' => $id_a,
            'description' => 'Bob',
            'email' => 'bob@example.invalid',
        ]);

        try {
            $mailSecControler->doEditAction();
            self::fail('LastErrorException expected');
        } catch (LastErrorException $lastErrorException) {
            self::assertStringContainsString("n'existe pas", $lastErrorException->getMessage());
        }
        self::assertSame('alice@example.invalid', $this->getAnnuaireSQL()->getInfo($id_a)['email']);
    }

    /**
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testDetailOtherEntity(): void
    {
        $id_a = $this->getAnnuaireSQL()->add(self::ID_E_COL, 'Alice', 'alice@example.invalid');
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_SERVICE, 'id_a' => $id_a]);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Le contact id_a=$id_a n'existe pas");
        $mailSecControler->detailAction();
    }

    /**
     * @throws ConflictException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function testDetailWithoutPermission(): void
    {
        $mailSecControler = $this->getMailSecControler();
        $this->authenticateNewUserWithPermission(['annuaire:lecture'], self::ID_E_SERVICE);
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_a' => 9999]);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Vous n'avez pas les droits nécessaires");
        $mailSecControler->detailAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testDetail(): void
    {
        $id_a = $this->getAnnuaireSQL()->add(self::ID_E_COL, 'Alice', 'alice@example.invalid');
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_a' => $id_a]);

        $this->expectOutputRegex('/alice@example.invalid/');
        $mailSecControler->detailAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testEdit(): void
    {
        $id_a = $this->getAnnuaireSQL()->add(self::ID_E_COL, 'Alice', 'alice@example.invalid');
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_a' => $id_a]);

        $this->expectOutputRegex('/alice@example.invalid/');
        $mailSecControler->editAction();
    }

    /**
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testDetailUnknownContact(): void
    {
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_COL, 'id_a' => 9999]);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Le contact id_a=9999 n'existe pas");
        $mailSecControler->detailAction();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testGroupeListContacts(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Vide');
        foreach (['Dan', 'Alice', 'Chloe', 'Bob', 'Eve'] as $description) {
            $id_a = $this->getAnnuaireSQL()->add(self::ID_E_COL, $description, "$description@example.invalid");
            $this->getAnnuaireGroupeSQL()->addToGroupe($id_g, $id_a);
        }
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_COL]);

        ob_start();
        $mailSecControler->groupeListAction();
        $html = ob_get_clean();

        self::assertStringContainsString('>2 autres</a>', $html);
        $contacts_info_list = array_column(
            $mailSecControler->getViewParameter()['listGroupe'],
            'contactsInfo',
            'nom'
        );
        self::assertSame(
            [
                'nb_contacts' => 5,
                'contacts' => '&quot;Alice&quot; &lt;Alice@example.invalid&gt;,<br/>'
                    . '&quot;Bob&quot; &lt;Bob@example.invalid&gt;,<br/>'
                    . '&quot;Chloe&quot; &lt;Chloe@example.invalid&gt;',
                'more_contacts' => '&quot;Dan&quot; &lt;Dan@example.invalid&gt;,<br/>'
                    . '&quot;Eve&quot; &lt;Eve@example.invalid&gt;',
            ],
            $contacts_info_list['Groupe']
        );
        self::assertSame(['nb_contacts' => 0, 'contacts' => ''], $contacts_info_list['Vide']);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testGroupeListInheritedContacts(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(RootEntity::ID_E, 'Global');
        $this->getAnnuaireGroupeSQL()->tooglePartage($id_g);
        foreach (['Alice', 'Bob', 'Chloe', 'Dan', 'Eve'] as $description) {
            $id_a = $this->getAnnuaireSQL()->add(RootEntity::ID_E, $description, "$description@example.invalid");
            $this->getAnnuaireGroupeSQL()->addToGroupe($id_g, $id_a);
        }
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_COL]);

        $this->expectOutputRegex('/>\s*2 autres\s*<\/span>/');
        $mailSecControler->groupeListAction();
    }

    /**
     * @throws LastErrorException
     */
    public function testAddContactToGroupe(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $id_a = $this->getAnnuaireSQL()->add(self::ID_E_COL, 'Alice', 'alice@example.invalid');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo([
            'id_e' => self::ID_E_COL,
            'id_g' => $id_g,
            'name' => '"Alice" <alice@example.invalid>',
        ]);

        try {
            $mailSecControler->addContactToGroupeAction();
            self::fail('LastMessageException expected');
        } catch (LastMessageException) {
            /** Nothing to do */
        }
        self::assertSame(1, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g, $id_a));
    }

    /**
     * @throws LastErrorException
     */
    public function testDeleteWithUnknownContact(): void
    {
        $id_a_first = $this->getAnnuaireSQL()->add(self::ID_E_COL, 'Alice', 'alice@example.invalid');
        $id_a_last = $this->getAnnuaireSQL()->add(self::ID_E_COL, 'Bob', 'bob@example.invalid');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_a' => [$id_a_first, 9999, $id_a_last]]);

        try {
            $mailSecControler->deleteAction();
            self::fail('LastMessageException expected');
        } catch (LastMessageException $lastMessageException) {
            self::assertStringContainsString('supprimé(s)', $lastMessageException->getMessage());
        }
        self::assertFalse($this->getAnnuaireSQL()->getInfo($id_a_first));
        self::assertFalse($this->getAnnuaireSQL()->getInfo($id_a_last));
    }

    /**
     * @throws LastErrorException
     */
    public function testDelWithUnknownGroupe(): void
    {
        $id_g_first = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Premier');
        $id_g_last = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Dernier');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_g' => [$id_g_first, 9999, $id_g_last]]);

        try {
            $mailSecControler->delGroupeAction();
            self::fail('LastMessageException expected');
        } catch (LastMessageException $lastMessageException) {
            self::assertStringContainsString('ont été supprimés', $lastMessageException->getMessage());
        }
        self::assertFalse($this->getAnnuaireGroupeSQL()->getInfoById($id_g_first));
        self::assertFalse($this->getAnnuaireGroupeSQL()->getInfoById($id_g_last));
    }

    /**
     * @throws LastMessageException
     */
    public function testDelContactWithoutSelection(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E_COL, 'Groupe');
        $mailSecControler = $this->getMailSecControler();
        $this->setPostInfo(['id_e' => self::ID_E_COL, 'id_g' => $id_g]);

        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Vous devez sélectionner au moins un contact à retirer');
        $mailSecControler->delContactFromGroupeAction();
    }

    private function setLastPost(string $field): void
    {
        unset($_SESSION[LastMessage::DEFAULT_SESSION_KEY]);
        $_SESSION[LastError::DEFAULT_SESSION_KEY] = 'Erreur';
        $_SESSION['last_post'] = [$field => "'><script>alert(1)</script>"];
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    #[DataProvider('contactFieldProvider')]
    public function testAnnuaireEscapesInput(string $field): void
    {
        $this->setLastPost($field);
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_COL]);

        $this->expectOutputRegex("/value='&#039;&gt;&lt;script&gt;/");
        $mailSecControler->annuaireAction();
    }

    public static function contactFieldProvider(): array
    {
        return [['description'], ['email']];
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function testGroupeListEscapesInput(): void
    {
        $this->setLastPost('nom');
        $mailSecControler = $this->getMailSecControler();
        $this->setGetInfo(['id_e' => self::ID_E_COL]);

        $this->expectOutputRegex("/value='&#039;&gt;&lt;script&gt;/");
        $mailSecControler->groupeListAction();
    }
}
