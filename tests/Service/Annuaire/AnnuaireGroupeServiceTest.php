<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Annuaire;

use AnnuaireGroupeSQL;
use AnnuaireSQL;
use BadRequestException;
use ConflictException;
use NotFoundException;
use Pastell\Service\Annuaire\AnnuaireGroupeService;
use PastellTestCase;
use SQLQuery;

final class AnnuaireGroupeServiceTest extends PastellTestCase
{
    private const ID_E = 1;
    private const ID_E_EMPTY = 2;

    private function getService(): AnnuaireGroupeService
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireGroupeService::class);
    }

    private function getAnnuaireSQL(): AnnuaireSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireSQL::class);
    }

    private function createContact(): int
    {
        return (int)$this->getAnnuaireSQL()->add(self::ID_E, 'Alice', 'alice@example.invalid');
    }

    public function testFindGroupeNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getService()->findGroupe(9999);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testListGroupes(): void
    {
        $this->getService()->createGroupe(self::ID_E_EMPTY, 'Groupe A');
        $this->getService()->createGroupe(self::ID_E_EMPTY, 'Groupe B');

        self::assertCount(2, $this->getService()->listGroupes(self::ID_E_EMPTY));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testCreateGroupeSuccess(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Nouveau groupe');

        self::assertSame('Nouveau groupe', $info['nom']);
        self::assertSame((string)self::ID_E, (string)$info['id_e']);
    }

    /**
     * @throws ConflictException
     */
    public function testCreateGroupeEmptyNom(): void
    {
        $this->expectException(BadRequestException::class);
        $this->getService()->createGroupe(self::ID_E, '');
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testCreateGroupeDuplicate(): void
    {
        $this->getService()->createGroupe(self::ID_E, 'Nouveau groupe');

        $this->expectException(ConflictException::class);
        $this->getService()->createGroupe(self::ID_E, 'Nouveau groupe');
    }

    /**
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function testAddContactToGroupeSuccess(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $id_g = (int)$info['id_g'];
        $id_a = $this->createContact();

        $this->getService()->addContactToGroupe($id_g, $id_a);

        $annuaireGroupe = $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
        self::assertNotEmpty($annuaireGroupe->getGroupeFromUtilisateur($id_a));
    }

    /**
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function testAddContactToGroupeAlreadyIn(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $id_g = (int)$info['id_g'];
        $id_a = $this->createContact();
        $this->getService()->addContactToGroupe($id_g, $id_a);

        $this->expectException(ConflictException::class);
        $this->getService()->addContactToGroupe($id_g, $id_a);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testAddContactToGroupeContactNotFound(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');

        $this->expectException(NotFoundException::class);
        $this->getService()->addContactToGroupe((int)$info['id_g'], 9999);
    }

    /**
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function testRemoveContactFromGroupeSuccess(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $id_g = (int)$info['id_g'];
        $id_a = $this->createContact();
        $this->getService()->addContactToGroupe($id_g, $id_a);

        $this->getService()->removeContactFromGroupe($id_g, $id_a);

        $annuaireGroupe = $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
        self::assertEmpty($annuaireGroupe->getGroupeFromUtilisateur($id_a));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testRemoveContactFromGroupeNotIn(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $id_a = $this->createContact();

        $this->expectException(NotFoundException::class);
        $this->getService()->removeContactFromGroupe((int)$info['id_g'], $id_a);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testDeleteGroupe(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $id_g = (int)$info['id_g'];

        $this->getService()->deleteGroupe(self::ID_E, $id_g);

        $this->expectException(NotFoundException::class);
        $this->getService()->findGroupe($id_g);
    }

    public function testGetInheritedGroupLabel(): void
    {
        self::assertSame(
            'groupe hérité de Bourg-en-Bresse: "Groupe"',
            $this->getService()->getInheritedGroupLabel(['denomination' => 'Bourg-en-Bresse', 'nom' => 'Groupe'])
        );
    }

    public function testGetGlobalGroupLabel(): void
    {
        self::assertSame(
            'groupe global: "Groupe"',
            $this->getService()->getInheritedGroupLabel(['denomination' => null, 'nom' => 'Groupe'])
        );
    }

    public function testFindInheritedGroupId(): void
    {
        $annuaireGroupeSQL = $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
        $id_g = $annuaireGroupeSQL->add(self::ID_E, 'Groupe');
        $annuaireGroupeSQL->tooglePartage($id_g);

        self::assertSame(
            $id_g,
            $this->getService()->findInheritedGroupId(
                [self::ID_E, self::ID_E_EMPTY],
                'groupe hérité de Bourg-en-Bresse: "Groupe"'
            )
        );
    }

    public function testFindUnsharedGroupId(): void
    {
        $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class)->add(self::ID_E, 'Groupe');

        self::assertNull(
            $this->getService()->findInheritedGroupId([self::ID_E], 'groupe hérité de Bourg-en-Bresse: "Groupe"')
        );
    }

    public function testFindGlobalGroupId(): void
    {
        $annuaireGroupeSQL = $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
        $id_g = $annuaireGroupeSQL->add(0, 'Groupe');
        $annuaireGroupeSQL->tooglePartage($id_g);

        self::assertSame(
            $id_g,
            $this->getService()->findInheritedGroupId([0, self::ID_E], 'groupe global: "Groupe"')
        );
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testFindGroupeOtherEntity(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');

        $this->expectException(NotFoundException::class);
        $this->getService()->findGroupeFromEntity(self::ID_E_EMPTY, (int)$info['id_g']);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testDeleteGroupeOtherEntity(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $id_g = (int)$info['id_g'];
        $id_a = $this->createContact();
        $this->getAnnuaireGroupeSQL()->addToGroupe($id_g, $id_a);

        try {
            $this->getService()->deleteGroupe(self::ID_E_EMPTY, $id_g);
            self::fail('NotFoundException expected');
        } catch (NotFoundException) {
            /** Nothing to do */
        }

        self::assertSame(1, $this->getService()->countGroupeContacts($id_g));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testToggleShare(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $id_g = (int)$info['id_g'];

        self::assertTrue($this->getService()->toggleShare(self::ID_E, $id_g));
        self::assertFalse($this->getService()->toggleShare(self::ID_E, $id_g));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testToggleShareOtherEntity(): void
    {
        $info = $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $id_g = (int)$info['id_g'];

        try {
            $this->getService()->toggleShare(self::ID_E_EMPTY, $id_g);
            self::fail('NotFoundException expected');
        } catch (NotFoundException) {
            /** Nothing to do */
        }

        self::assertSame(0, (int)$this->getService()->findGroupe($id_g)['partage']);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testEditContactWithGroupes(): void
    {
        $id_g = (int)$this->getService()->createGroupe(self::ID_E, 'Groupe')['id_g'];
        $id_a = $this->createContact();

        $this->getService()->editContactWithGroupes(self::ID_E, $id_a, 'Bob', 'bob@example.invalid', [$id_g]);

        $contact_info = $this->getAnnuaireSQL()->getInfo($id_a);
        self::assertSame('Bob', $contact_info['description']);
        self::assertSame('bob@example.invalid', $contact_info['email']);
        self::assertSame(1, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g, $id_a));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testEditContactInvalidGroupe(): void
    {
        $id_g_other = (int)$this->getService()->createGroupe(self::ID_E_EMPTY, 'Autre')['id_g'];
        $id_a = $this->createContact();
        $contact_info = $this->getAnnuaireSQL()->getInfo($id_a);

        try {
            $this->getService()
                ->editContactWithGroupes(self::ID_E, $id_a, 'Bob', 'bob@example.invalid', [$id_g_other]);
            self::fail('NotFoundException expected');
        } catch (NotFoundException) {
            /** Nothing to do */
        }

        self::assertSame($contact_info, $this->getAnnuaireSQL()->getInfo($id_a));
    }

    /**
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testEditContactInvalidEmail(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E, 'Groupe');
        $id_a = $this->createContact();
        $this->getAnnuaireGroupeSQL()->addToGroupe($id_g, $id_a);

        try {
            $this->getService()->editContactWithGroupes(self::ID_E, $id_a, 'Bob', 'not-an-email', []);
            self::fail('BadRequestException expected');
        } catch (BadRequestException) {
            /** Nothing to do */
        }

        self::assertSame(1, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g, $id_a));
    }

    public function testListInheritedGroupes(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E, 'Groupe');
        $this->getAnnuaireGroupeSQL()->tooglePartage($id_g);

        $groupe_list = $this->getService()->listInheritedGroupes(self::ID_E_EMPTY);

        self::assertCount(1, $groupe_list);
        self::assertSame('Groupe', $groupe_list[0]['nom']);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testSearchGroupeLabels(): void
    {
        $this->getService()->createGroupe(self::ID_E, 'Groupe');
        $this->getService()->createGroupe(self::ID_E, 'Autre');

        self::assertSame(['groupe: "Groupe"'], $this->getService()->searchGroupeLabels(self::ID_E, 'Gr'));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testListGroupeContacts(): void
    {
        $id_g = (int)$this->getService()->createGroupe(self::ID_E, 'Groupe')['id_g'];
        $this->getService()->addContactToGroupe($id_g, $this->createContact());

        self::assertSame('Alice', $this->getService()->listGroupeContacts($id_g)[0]['description']);
        self::assertSame(1, $this->getService()->countGroupeContacts($id_g));
    }

    public function testListFirstContacts(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E, 'Groupe');
        $nb_contacts = AnnuaireGroupeSQL::NB_MAX + 5;
        for ($i = 0; $i < $nb_contacts; $i++) {
            $id_a = $this->getAnnuaireSQL()->add(self::ID_E, "Contact $i", "contact-$i@example.invalid");
            $this->getAnnuaireGroupeSQL()->addToGroupe($id_g, $id_a);
        }

        $contacts_by_groupe = $this->getService()->listFirstContactsByGroupe([$id_g], 3);

        self::assertCount(AnnuaireGroupeSQL::NB_MAX + 3, $contacts_by_groupe[$id_g]);
        self::assertSame($nb_contacts, (int)$contacts_by_groupe[$id_g][0]['nb_contacts']);
        self::assertSame([], $this->getService()->listFirstContactsByGroupe([], 3));
    }

    private function getAnnuaireGroupeSQL(): AnnuaireGroupeSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
    }

    /**
     * @throws NotFoundException
     */
    public function testDeleteGroupeList(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E, 'Groupe');
        $id_g_other = $this->getAnnuaireGroupeSQL()->add(self::ID_E_EMPTY, 'Autre');

        $nb_deleted = $this->getService()->deleteGroupeList(self::ID_E, [$id_g_other, $id_g]);

        self::assertSame(1, $nb_deleted);
        self::assertFalse($this->getAnnuaireGroupeSQL()->getInfoById($id_g));
        self::assertNotFalse($this->getAnnuaireGroupeSQL()->getInfoById($id_g_other));
    }

    public function testDeleteUnknownGroupeList(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getService()->deleteGroupeList(self::ID_E, [9998, 9999]);
    }

    /**
     * @throws NotFoundException
     */
    public function testRemoveContactList(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E, 'Groupe');
        $id_a = $this->createContact();
        $this->getAnnuaireGroupeSQL()->addToGroupe($id_g, $id_a);

        $nb_removed = $this->getService()->removeContactListFromGroupe(self::ID_E, $id_g, [9999, $id_a]);

        self::assertSame(1, $nb_removed);
        self::assertSame(0, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g, $id_a));
    }

    public function testRemoveUnknownContactList(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E, 'Groupe');

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("Les contacts sélectionnés ne sont pas dans le groupe id_g=$id_g");
        $this->getService()->removeContactListFromGroupe(self::ID_E, $id_g, [9998, 9999]);
    }

    public function testRemoveContactListOtherEntity(): void
    {
        $id_g = $this->getAnnuaireGroupeSQL()->add(self::ID_E, 'Groupe');
        $id_a = $this->createContact();
        $this->getAnnuaireGroupeSQL()->addToGroupe($id_g, $id_a);

        try {
            $this->getService()->removeContactListFromGroupe(self::ID_E_EMPTY, $id_g, [$id_a]);
            self::fail('NotFoundException expected');
        } catch (NotFoundException) {
            self::assertSame(1, $this->getAnnuaireGroupeSQL()->isInGroupe($id_g, $id_a));
        }
    }
}
