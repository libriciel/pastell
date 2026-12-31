<?php

use Pastell\Service\Droit\DroitType;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\RoleService;
use Pastell\Service\Menu\MenuGaucheService;

class RoleControler extends PastellControler
{
    public function _beforeAction(): void
    {
        parent::_beforeAction();
        $this->setMenuGaucheSelect(MenuGaucheService::ROLE_INDEX);
        $this->setViewParameter('menu', $this->getInstance(MenuGaucheService::class)->getConfigurationMenu());
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function indexAction(): void
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ROLE, DroitType::LECTURE);
        $this->setViewParameter('allRole', $this->getInstance(RoleService::class)->getAllRole());
        if ($this->hasDroitFor(RootEntity::ID_E, DroitService::DROIT_ROLE, DroitType::EDITION)) {
            $this->setViewParameter('nouveau_bouton_url', ["Ajouter" => "Role/edition"]);
        }
        $this->setViewParameter('page_title', "Rôles");
        $this->setViewParameter('template_milieu', "RoleIndex");
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function detailAction(): void
    {
        $role = (string)$this->getGetInfo()->get('role');
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ROLE, DroitType::LECTURE);
        $roleService = $this->getInstance(RoleService::class);
        $this->setViewParameter('role', $role);
        $this->setRootDroitViewParameter(DroitService::DROIT_ROLE, DroitType::EDITION);
        $this->setViewParameter('role_info', $roleService->getInfo($role));
        $this->setViewParameter('all_droit_utilisateur', $roleService->getUnrestrictedDroitMap($role));
        $this->setViewParameter('page_title', "Gestion du rôle $role et des droits associés");
        $this->setViewParameter('template_milieu', 'RoleDetail');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws LastErrorException
     */
    public function editionAction(): void
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ROLE, DroitType::EDITION);
        $role = $this->getGetInfo()->get('role');

        if ($role) {
            $this->setViewParameter('nouveau', false);
            $this->setViewParameter('page_title', "Modification du rôle $role ");
            $role_info = $this->getInstance(RoleService::class)->getInfo($role);
            if ($role_info === null) {
                throw new NotFoundException("Le rôle n'existe pas");
            }
            $this->setViewParameter('role_info', $role_info);
            $this->setViewParameter('cancelRedirectUrl', '/Role/detail?role=' . $role);
        } else {
            $this->setViewParameter('nouveau', true);
            $this->setViewParameter('page_title', "Ajout d'un rôle");
            $this->setViewParameter('role_info', ['libelle' => '','role' => '']);
            $this->setViewParameter('cancelRedirectUrl', '/Role/index');
        }
        $this->setViewParameter('template_milieu', 'RoleEdition');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doEditionAction(): void
    {
        $role = (string)$this->getPostInfo()->get('role');
        $libelle = (string)$this->getPostInfo()->get('libelle');
        $is_new = (bool)$this->getPostInfo()->get('nouveau');
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ROLE, DroitType::EDITION);

        if (!$is_new && !empty($role) && empty($libelle)) {
            $this->setLastError('Le libellé est obligatoire');
            $this->redirect('/Role/edition?role=' . urlencode($role));
        }
        if (empty($libelle) || empty($role)) {
            $this->setLastError('Les deux champs sont obligatoires');
            $this->redirect('/Role/edition');
        }

        $role = $this->getInstance(RoleService::class)->editRole($role, $libelle, $is_new);
        $this->redirect("/Role/detail?role=$role");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doDeleteAction(): void
    {
        $role = (string)$this->getPostInfo()->get('role');
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ROLE, DroitType::EDITION);

        try {
            $this->getInstance(RoleService::class)->deleteRole($role);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Role/detail?role=$role");
        }
        $this->setLastMessage("Le rôle $role a été supprimé");
        $this->redirect('/Role/index');
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doDetailAction(): void
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ROLE, DroitType::EDITION);
        $role = $this->getPostInfo()->get('role');
        $droit = $this->getPostInfo()->get('droit', []);

        $this->getInstance(RoleService::class)->updateDroit($role, $droit);
        $this->setLastMessage("Le rôle $role a été mis à jour");
        $this->redirect("/Role/detail?role=$role");
    }
}
