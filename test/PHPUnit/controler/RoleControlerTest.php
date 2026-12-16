<?php

use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;

class RoleControlerTest extends ControlerTestCase
{
    /** @var  RoleControler */
    private $roleControler;

    private function getRoleSQL(): RoleSQL
    {
        return $this->getObjectInstancier()->getInstance(RoleSQL::class);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->roleControler = $this->getControlerInstance("RoleControler");
    }

    public function testIndexAction()
    {
        $this->expectOutputRegex("##");
        $this->roleControler->indexAction();
    }

    public function testDetailAction()
    {
        $this->expectOutputRegex("##");
        $this->roleControler->detailAction();
    }

    public function testEditionAction()
    {
        $this->expectOutputRegex("##");
        $this->roleControler->editionAction();
    }

    public function testEditionAction2()
    {
        $this->expectOutputRegex("##");
        $_GET = ['role' => 'admin'];
        $this->roleControler->editionAction();
    }

    public function testDoEditionAction()
    {
        $this->expectException("LastMessageException");
        $this->setPostInfo(['role' => 'test','libelle' => 'test']);
        $this->roleControler->doEditionAction();
    }

    public function testDoDeleteAction()
    {
        $this->expectException("LastMessageException");
        $this->roleControler->doDeleteAction();
    }

    /**
     * @throws LastMessageException
     */
    public function testDoDeleteActionBlockedWhenRoleUsedInAnnuaire(): void
    {
        $this->expectException("LastErrorException");
        $annuaireRoleSQL = $this->getObjectInstancier()->getInstance(AnnuaireRoleSQL::class);
        $annuaireRoleSQL->add('Groupe Test', self::ID_E_COL, self::ID_E_COL, 'admin');
        $this->setPostInfo(['role' => 'admin']);
        $this->roleControler->doDeleteAction();
    }

    public function testDoDeleteActionRoleAttributed(): void
    {
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage('Le rôle admin est attribué à des utilisateurs');
        $this->setPostInfo(['role' => 'admin']);
        $this->roleControler->doDeleteAction();
    }

    public function testDoDetailAction()
    {
        $this->expectException("LastMessageException");
        $this->setPostInfo(['role' => 'test','droit' => [DroitService::getDroitFor(DroitService::DROIT_SYSTEM, DroitType::LECTURE) => 'selected']]);
        $this->roleControler->doDetailAction();
    }

    /**
     * @throws LastErrorException
     */
    public function testDoDetailActionFiltersUnknownDroits(): void
    {
        $validDroit = DroitService::getDroitFor(DroitService::DROIT_SYSTEM, DroitType::LECTURE);
        $this->setPostInfo([
            'role' => 'test',
            'droit' => [$validDroit, 'droit:inconnu'],
        ]);

        try {
            $this->roleControler->doDetailAction();
        } catch (LastMessageException) {
            /** Nothing to do */
        }

        self::assertSame([$validDroit], $this->getRoleSQL()->getDroitList('test'));
    }

    public function testDoEditionActionNewRole(): void
    {
        $this->setPostInfo(
            [
                'role' => 'test',
                'libelle' => 'test',
                'nouveau' => true
            ]
        );

        try {
            $this->roleControler->doEditionAction();
        } catch (LastMessageException $e) {
            /** Nothing to do */
        }

        self::assertSame(
            [
                DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE),
                DroitService::getDroitFor(DroitService::DROIT_JOURNAL, DroitType::LECTURE),
            ],
            $this->getRoleSQL()->getDroitList('test')
        );
    }

    public function testEditionUpdatesLibelle(): void
    {
        $this->setPostInfo(['role' => 'autre', 'libelle' => 'Autre libellé']);

        try {
            $this->roleControler->doEditionAction();
        } catch (LastMessageException) {
            /** Nothing to do */
        }

        self::assertSame('Autre libellé', $this->getRoleSQL()->getInfo('autre')['libelle']);
        self::assertSame([], $this->getRoleSQL()->getDroitList('autre'));
    }

    public function testEditionActionNoInput(): void
    {
        try {
            $this->roleControler->doEditionAction();
        } catch (LastErrorException $e) {
            static::assertStringContainsString('Les deux champs sont obligatoires', $e->getMessage());
        }
    }
}
