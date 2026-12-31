<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Annuaire;

use AnnuaireGroupeSQL;
use AnnuaireSQL;
use BadRequestException;
use ConflictException;
use NotFoundException;
use Pastell\Service\Annuaire\AnnuaireContactService;
use PastellTestCase;
use SQLQuery;

final class AnnuaireContactServiceTest extends PastellTestCase
{
    private const ID_E = 1;
    private const ID_E_OTHER = 2;

    private function getService(): AnnuaireContactService
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireContactService::class);
    }

    private function getAnnuaireSQL(): AnnuaireSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireSQL::class);
    }

    private function getAnnuaireGroupe(): AnnuaireGroupeSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testCreateSuccess(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');

        $info = $this->getAnnuaireSQL()->getInfo($id_a);
        self::assertSame('alice@example.invalid', $info['email']);
        self::assertSame('Alice', $info['description']);
    }

    /**
     * @throws ConflictException
     */
    public function testCreateInvalidEmail(): void
    {
        $this->expectException(BadRequestException::class);
        $this->getService()->create(self::ID_E, 'Alice', 'not-an-email');
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testCreateDuplicateEmail(): void
    {
        $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');

        $this->expectException(ConflictException::class);
        $this->getService()->create(self::ID_E, 'Alice bis', 'alice@example.invalid');
    }

    /**
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function testEditSuccess(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');
        $this->getService()->edit($id_a, 'Alice Updated', 'alice-new@example.invalid');

        $info = $this->getAnnuaireSQL()->getInfo($id_a);
        self::assertSame('alice-new@example.invalid', $info['email']);
        self::assertSame('Alice Updated', $info['description']);
    }

    /**
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function testEditSameEmailDoesNotConflict(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');
        $this->getService()->edit($id_a, 'Alice Updated', 'alice@example.invalid');

        $info = $this->getAnnuaireSQL()->getInfo($id_a);
        self::assertSame('Alice Updated', $info['description']);
    }

    /**
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function testEditInvalidEmail(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');

        $this->expectException(BadRequestException::class);
        $this->getService()->edit($id_a, 'Alice', 'not-an-email');
    }

    /**
     * @throws BadRequestException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function testEditDuplicateEmail(): void
    {
        $this->getService()->create(self::ID_E, 'Bob', 'bob@example.invalid');
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');

        $this->expectException(ConflictException::class);
        $this->getService()->edit($id_a, 'Alice', 'bob@example.invalid');
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testEditContactNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getService()->edit(9999, 'Nobody', 'nobody@example.invalid');
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testDeleteRemovesContact(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');
        $this->getService()->delete(self::ID_E, $id_a);

        self::assertFalse($this->getAnnuaireSQL()->getInfo($id_a));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testDeleteRemovesGroupMemberships(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');
        $annuaireGroupe = $this->getAnnuaireGroupe();
        $id_g = $annuaireGroupe->add(self::ID_E, 'Groupe test');
        $annuaireGroupe->addToGroupe((int)$id_g, $id_a);

        self::assertNotEmpty($annuaireGroupe->getGroupeFromUtilisateur($id_a));

        $this->getService()->delete(self::ID_E, $id_a);

        self::assertEmpty($annuaireGroupe->getGroupeFromUtilisateur($id_a));
    }

    public function testFindContactNotFound(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getService()->findContact(9999);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testFindContactOtherEntity(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');

        $this->expectException(NotFoundException::class);
        $this->getService()->findContactFromEntity(self::ID_E_OTHER, $id_a);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testFindContactFromLabel(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');

        self::assertSame(
            $id_a,
            $this->getService()->findContactIdFromLabel(self::ID_E, '"Alice" <alice@example.invalid>')
        );
    }

    public function testFindUnknownContactLabel(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'email unknown@example.invalid est inconnu");
        $this->getService()->findContactIdFromLabel(self::ID_E, '"Unknown" <unknown@example.invalid>');
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testListContactsWithGroupes(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');
        $this->getService()->create(self::ID_E, 'Bob', 'bob@example.invalid');
        $id_g = $this->getAnnuaireGroupe()->add(self::ID_E, 'Groupe test');
        $this->getAnnuaireGroupe()->addToGroupe($id_g, $id_a);

        $contact_list = $this->getService()->listContacts(self::ID_E, 0, 100, '', $id_g);

        self::assertCount(1, $contact_list);
        self::assertSame('Groupe test', $contact_list[0]['groupe'][0]['nom']);
        self::assertSame([], $this->getService()->listContacts(self::ID_E, 0, 100, 'Bob', 0)[0]['groupe']);
        self::assertSame(1, $this->getService()->countContacts(self::ID_E, '', $id_g));
        self::assertSame(2, $this->getService()->countContacts(self::ID_E, '', 0));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testSearchContactLabels(): void
    {
        $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');
        $this->getService()->create(self::ID_E, 'Bob', 'bob@example.invalid');

        self::assertSame(
            ['"Alice" <alice@example.invalid>'],
            $this->getService()->searchContactLabels(self::ID_E, 'ali')
        );
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function testDeleteFromOtherEntity(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');
        $id_g = $this->getAnnuaireGroupe()->add(self::ID_E, 'Groupe test');
        $this->getAnnuaireGroupe()->addToGroupe($id_g, $id_a);

        try {
            $this->getService()->delete(self::ID_E_OTHER, $id_a);
            self::fail('NotFoundException expected');
        } catch (NotFoundException) {
            /** Nothing to do */
        }

        self::assertNotFalse($this->getAnnuaireSQL()->getInfo($id_a));
        self::assertNotEmpty($this->getAnnuaireGroupe()->getGroupeFromUtilisateur($id_a));
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function testDeleteList(): void
    {
        $id_a = $this->getService()->create(self::ID_E, 'Alice', 'alice@example.invalid');
        $id_a_other = $this->getService()->create(self::ID_E_OTHER, 'Bob', 'bob@example.invalid');

        $nb_deleted = $this->getService()->deleteList(self::ID_E, [$id_a_other, $id_a]);

        self::assertSame(1, $nb_deleted);
        self::assertFalse($this->getAnnuaireSQL()->getInfo($id_a));
        self::assertNotFalse($this->getAnnuaireSQL()->getInfo($id_a_other));
    }

    public function testDeleteUnknownList(): void
    {
        $this->expectException(NotFoundException::class);
        $this->getService()->deleteList(self::ID_E, [9998, 9999]);
    }
}
