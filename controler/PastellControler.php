<?php

use Monolog\Logger;
use Pastell\Security\LibricielFeedbackReader;
use Pastell\Service\Document\DocumentEmailService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\EntityNavigationService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Journal\JournalEntryService;
use Pastell\Service\LoginPageConfigurationService;
use Pastell\Service\Menu\HelpUrlService;
use Pastell\Service\Menu\MenuGaucheService;
use Pastell\Service\Module\ModuleListService;
use Pastell\Service\Utilisateur\PasswordInvalidationService;
use Pastell\Service\Utilisateur\SessionStatus;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;
use Pastell\ViewModel\DeleteConfirmation;

class PastellControler extends Controler
{
    private InternalAPI $internalAPI;

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function _beforeAction()
    {
        if (!$this->getAuthentification()->isConnected()) {
            $request_uri = $_SERVER['REQUEST_URI'];
            if ($this->getGetInfo()->get(FrontController::PAGE_REQUEST)) {
                $this->setLastError('Veuillez saisir vos identifiants de connexion pour accéder à cette page.');
            }
            $this->redirect('/Connexion/connexion?request_uri=' . urlencode($request_uri));
        }
        $sessionStatus = $this->getInstance(PasswordInvalidationService::class)->getSessionStatus(
            (int)$this->getId_u(),
            $this->getAuthentification()->getConnectedAt(),
        );
        if ($sessionStatus === SessionStatus::INVALIDATED) {
            $this->getAuthentification()->deconnexion();
            $this->getInstance(CSRFToken::class)->deleteToken();
            $this->setLastError('Votre session a été invalidée, veuillez vous reconnecter');
            $this->redirect('/Connexion/connexion?request_uri=' . urlencode($_SERVER['REQUEST_URI']));
        }
        if ($sessionStatus === SessionStatus::DISABLED) {
            $request_uri = $_SERVER['REQUEST_URI'];
            $this->setLastError('Votre compte a été désactivé');
            $this->redirect('/Connexion/connexion?request_uri=' . urlencode($request_uri));
        }
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    protected function setDroitsDaemon(int $id_e): void
    {
        $this->setDroitViewParameter($id_e, DroitService::DROIT_DAEMON, DroitType::LECTURE);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_DAEMON, DroitType::EDITION);
        $this->setViewParameter('daemon_exists', $this->getDaemonSQL()->getDaemonByEntity($id_e));
        $this->setViewParameter(
            'daemon_global_lecture',
            $this->hasDroitFor(
                EntiteSQL::ID_E_ENTITE_RACINE,
                DroitService::DROIT_DAEMON,
                DroitType::LECTURE
            )
        );
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @deprecated 4.1.21 Use checkDroitFor() instead
     */
    public function hasConnecteurDroitEdition(int $id_e): void
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @deprecated 4.1.21 Use checkDroitFor() instead
     */
    public function hasConnecteurDroitLecture(int $id_e): void
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @deprecated 4.1.21 Use checkDroitFor() instead
     */
    public function hasConnectorActionPermission(int $entityId): void
    {
        $this->checkDroitFor($entityId, DroitService::DROIT_CONNECTEUR, DroitType::ACTION);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @deprecated 4.1.21 Use checkDroitFor() instead
     */
    public function hasUtilisateurDroitLecture(int $id_e): void
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @deprecated 4.1.21 Use checkDroitFor() instead
     */
    public function hasEntiteDroitLecture(int $id_e): void
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @deprecated 4.1.21 Use checkDroitFor() instead
     */
    public function hasDroitEdition($id_e)
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @deprecated 4.1.21 Use checkDroitFor() instead
     */
    public function verifDroit($id_e, $droit, $redirect_to = ""): bool
    {
        if ($id_e && !$this->getInstance(EntityInfoService::class)->getInfo((int)$id_e)) {
            if ($this->hasDroit(0, $droit)) {
                return true;
            }
            $this->setLastError("L'entité $id_e n'existe pas");
            $this->redirect('/index.php');
        }

        if (!$this->hasDroit($id_e, $droit)) {
            $this->setLastError("Vous n'avez pas les droits nécessaires ($id_e:$droit) pour accéder à cette page");
            $this->redirect($redirect_to);
        }

        return true;
    }

    /**
     * @deprecated 4.1.21 Use hasDroitFor() instead
     */
    public function hasDroit($id_e, $droit): bool
    {
        if (!$this->getId_u()) {
            return true;
        }
        return $this->getDroitService()->hasDroit($this->getId_u(), $droit, $id_e);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function checkDroitFor(int $id_e, string $droit_id, DroitType $droit_type, string $redirect_to = ''): void
    {
        try {
            if (!$this->getDroitService()->hasDroitFor((int) $this->getId_u(), $id_e, $droit_id, $droit_type)) {
                $droit = DroitService::getDroitFor($droit_id, $droit_type);
                $this->setLastError("Vous n'avez pas les droits nécessaires ($id_e:$droit) pour accéder à cette page");
                $this->redirect($redirect_to);
            }
        } catch (NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect('/index.php');
        }
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    protected function checkPostRequest(): void
    {
        if ($this->getServerInfo('REQUEST_METHOD') !== 'POST') {
            $this->setLastError("Cette action n'est possible que depuis le formulaire prévu à cet effet");
            $this->redirect();
        }
    }

    /**
     * @throws NotFoundException
     */
    public function hasDroitFor(int $id_e, string $droit_id, DroitType $droit_type): bool
    {
        return $this->getDroitService()->hasDroitFor((int) $this->getId_u(), $id_e, $droit_id, $droit_type);
    }

    /**
     * @throws NotFoundException
     */
    public function setDroitViewParameter(int $id_e, string $droit_id, DroitType $droit_type): void
    {
        $this->setViewParameter(
            $droit_id . '_' . $droit_type->value,
            $this->hasDroitFor($id_e, $droit_id, $droit_type)
        );
    }

    /**
     * @throws NotFoundException
     */
    public function setRootDroitViewParameter(string $droit_id, DroitType $droit_type): void
    {
        $this->setViewParameter(
            'root_' . $droit_id . '_' . $droit_type->value,
            $this->hasDroitFor(RootEntity::ID_E, $droit_id, $droit_type)
        );
    }

    public function getId_u()
    {
        return $this->getAuthentification()->getId();
    }

    public function setMenuGaucheSelect(string $menu_gauche_id): void
    {
        $this->setViewParameter('menu_gauche_select', $menu_gauche_id);
    }

    public function setNavigationInfo(int $id_e, string $url): void
    {
        $this->setViewParameter(
            'navigation',
            $this->getInstance(EntityNavigationService::class)->getNavigation((int)$this->getId_u(), $id_e)
        );
        $this->setViewParameter('navigation_url', $url);
    }

    public function render(string $template): void
    {
        $this->setViewParameter('manifest_info', $this->getManifestFactory()
            ->getPastellManifest()
            ->getInfo());
        parent::render($template);
    }

    /**
     * @throws NotFoundException
     */
    public function renderDefault(): void
    {
        $this->setBreadcrumbs();
        $this->setViewParameter('all_module', $this->getAllModule());
        $this->setViewParameter('authentification', $this->getInstance(Authentification::class));
        $this->setViewParameter('libricielFeedback', $this->getInstance(LibricielFeedbackReader::class));

        $this->setViewParameter('timer', $this->getInstance(PastellTimer::class));
        $this->setViewParameter('menu_gauche_template', 'MenuGauche');

        if (!$this->isViewParameter('menu')) {
            $this->setViewParameter('pages_without_left_menu', true);
        }
        if (!$this->isViewParameter('menu_gauche_select')) {
            $page_request = $this->getGetInfo()->get(FrontController::PAGE_REQUEST);
            $this->setMenuGaucheSelect($page_request ?: '');
        }
        if (!$this->isViewParameter('navigation_url')) {
            $this->setViewParameter('navigation_url', 'Document/index');
        }

        if ($this->getAuthentification()->isConnected()) {
            $this->setViewParameter(
                'menu_administration_link',
                $this->getDroitService()->hasAdministrationAccess((int)$this->getId_u())
            );

            $has_system_lecture = $this->hasDroitFor(
                RootEntity::ID_E,
                DroitService::DROIT_SYSTEM,
                DroitType::LECTURE
            );

            $daemon_lecture = $this->hasDroitFor(
                EntiteSQL::ID_E_ENTITE_RACINE,
                DroitService::DROIT_DAEMON,
                DroitType::LECTURE
            );
            $this->setViewParameter('menu_daemon_lecture', $daemon_lecture);
            $this->setViewParameter('menu_system_lecture', $has_system_lecture);

            if ($daemon_lecture) {
                $this->setViewParameter(
                    'nb_job_lock',
                    $this->getJobQueueSQL()->getNbLockSinceOneHour()
                );
                $this->setViewParameter(
                    'daemon_stopped_warning',
                    $this->getInstance(DaemonManager::class)->status() === DaemonManager::IS_STOPPED
                );
            }
        }
        $this->setViewParameter('helpURL', $this->getInstance(HelpUrlService::class)->getHelpUrl());
        parent::renderDefault();
    }

    /**
     * @throws NotFoundException
     */
    public function renderDeleteConfirmation(string $pageTitle, DeleteConfirmation $deleteConfirmation): void
    {
        $this->setViewParameter('page_title', $pageTitle);
        $this->setViewParameter('delete_confirmation', $deleteConfirmation);
        $this->setViewParameter('template_milieu', 'DeleteConfirmation');
        $this->renderDefault();
    }

    public function setDaemonMenuGauche(): void
    {
        $this->setViewParameter(
            'menu',
            $this->getInstance(MenuGaucheService::class)->getDaemonMenu($this->getId_u())
        );
    }
    public function setEntiteMenuGauche(int $id_e): void
    {
        $this->setViewParameter(
            'menu',
            $this->getInstance(MenuGaucheService::class)->getEntiteMenu($id_e, $this->getId_u())
        );
    }

    /**
     * @throws NotFoundException
     */
    public function setDocumentMenuGauche(int $id_e): void
    {
        $all_module = $this->getAllModule();
        $this->setViewParameter(
            'menu',
            $this->getInstance(MenuGaucheService::class)->getDocumentMenu($all_module, $id_e)
        );
    }

    public function setBreadcrumbs()
    {
        if (!$this->isViewParameter('id_e_menu')) {
            $recuperateur = $this->getGetInfo();
            $this->setViewParameter('id_e_menu', $recuperateur->getInt('id_e'));
            $this->setViewParameter('type_e_menu', get_hecho(
                $recuperateur->get(
                    'type',
                    $this->isViewParameter('type_e_menu') ? $this->getViewParameterByKey('type_e_menu') : ''
                )
            ));
        }

        $entity_id_list = $this->getInstance(UtilisateurEntiteService::class)->getEntite(
            $this->getId_u(),
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
        );

        $this->setViewParameter(
            'display_entite_racine',
            $this->getViewParameterByKey('id_e_menu') != RootEntity::ID_E
            && (
                count($entity_id_list) > 1
                || (isset($entity_id_list[0]) && $entity_id_list[0] == RootEntity::ID_E)
            )
        );
    }

    /**
     * @throws NotFoundException
     */
    public function getAllModule(): array
    {
        return $this->getInstance(ModuleListService::class)->getModuleListOrderByType($this->getId_u());
    }

    public function apiCall($method, $ressource, $data)
    {
        if (!isset($this->internalAPI)) {
            $this->internalAPI = $this->getObjectInstancier()->getInstance(InternalAPI::class);
            $this->internalAPI->setCallerType(InternalAPI::CALLER_TYPE_CONSOLE);
            $this->internalAPI->setFileUploader($this->getObjectInstancier()->getInstance(FileUploader::class));
            $this->internalAPI->setUtilisateurId($this->getId_u());
        }
        return $this->internalAPI->$method($ressource, $data);
    }

    protected function apiGet($ressource)
    {
        return $this->apiCall('get', $ressource, $this->getGetInfo()->getAll());
    }

    protected function apiPost($ressource)
    {
        return $this->apiCall('post', $ressource, $this->getPostInfo()->getAll());
    }

    protected function apiDelete($ressource)
    {
        return $this->apiCall('delete', $ressource, []);
    }

    protected function apiPatch($ressource)
    {
        return $this->apiCall('patch', $ressource, $this->getPostInfo()->getAll());
    }

    /**
     * @deprecated 4.1.27 Use getInstance() with the required SQL model class instead
     */
    public function getSQLQuery(): SQLQuery
    {
        return $this->getInstance(SQLQuery::class);
    }

    /**
     * @deprecated 4.1.27 Use EntityInfoService, EntityHierarchyService or EntityUpdateService instead
     */
    public function getEntiteSQL(): EntiteSQL
    {
        return $this->getInstance(EntiteSQL::class);
    }

    /**
     * @deprecated Since 4.1.24, Use UtilisateurRoleService / DroitService / UtilisateurEntiteService instead
     */
    public function getRoleUtilisateur(): RoleUtilisateur
    {
        return $this->getInstance(RoleUtilisateur::class);
    }

    public function getDroitService(): DroitService
    {
        return $this->getInstance(DroitService::class);
    }

    public function getDaemonManager(): DaemonManager
    {
        return $this->getInstance(DaemonManager::class);
    }

    public function getJobQueueSQL(): JobQueueSQL
    {
        return $this->getInstance(JobQueueSQL::class);
    }

    /**
     * @return Authentification
     */
    public function getAuthentification(): Authentification
    {
        return $this->getInstance(Authentification::class);
    }

    public function getDonneesFormulaireFactory(): DonneesFormulaireFactory
    {
        return $this->getObjectInstancier()->getInstance(DonneesFormulaireFactory::class);
    }

    /**
     * @deprecated 4.1.27 Use ConnecteurInfoService instead
     */
    public function getConnecteurEntiteSQL(): ConnecteurEntiteSQL
    {
        return $this->getInstance(ConnecteurEntiteSQL::class);
    }

    /**
     * @deprecated 4.1.27 Use WorkerManagementService instead
     */
    public function getWorkerSQL(): WorkerSQL
    {
        return $this->getInstance(WorkerSQL::class);
    }

    public function getDaemonSQL(): DaemonSQL
    {
        return $this->getInstance(DaemonSQL::class);
    }

    public function getConfigurationSQL(): ConfigurationSQL
    {
        return $this->getInstance(ConfigurationSQL::class);
    }

    /**
     * @deprecated 4.1.25 Use getJournalEntryService() instead
     */
    public function getJournal(): Journal
    {
        return $this->getInstance(Journal::class);
    }

    public function getJournalEntryService(): JournalEntryService
    {
        return $this->getInstance(JournalEntryService::class);
    }

    public function getDocumentTypeFactory(): DocumentTypeFactory
    {
        return $this->getInstance(DocumentTypeFactory::class);
    }

    public function getConnecteurFactory(): ConnecteurFactory
    {
        return $this->getInstance(ConnecteurFactory::class);
    }

    /**
     * @deprecated 4.1.27 Use UserInfoService, UserUpdateService or UtilisateurListService instead
     */
    public function getUtilisateur(): UtilisateurSQL
    {
        return $this->getInstance(UtilisateurSQL::class);
    }

    /**
     * @deprecated 4.1.25 Use UserInfoService or UtilisateurListService instead
     */
    public function getUtilisateurListe(): UtilisateurListe
    {
        return $this->getInstance(UtilisateurListe::class);
    }

    public function getActionExecutorFactory(): ActionExecutorFactory
    {
        return $this->getInstance(ActionExecutorFactory::class);
    }

    public function getActionPossible(): ActionPossible
    {
        return $this->getInstance(ActionPossible::class);
    }

    /**
     * @deprecated 4.1.27 Use DocumentInfoService instead
     */
    public function getDocumentSQL(): DocumentSQL
    {
        return $this->getInstance(DocumentSQL::class);
    }

    /**
     * @deprecated 4.1.25 Use DocumentEntiteSQL, DocumentRoleService and DocumentEntiteService instead
     */
    public function getDocumentEntite(): DocumentEntite
    {
        return $this->getInstance(DocumentEntite::class);
    }

    public function getDocumentEmailService(): DocumentEmailService
    {
        return $this->getInstance(DocumentEmailService::class);
    }

    public function getActionChange(): ActionChange
    {
        return $this->getInstance(ActionChange::class);
    }

    /**
     * @deprecated 4.1.27 Use RoleService instead
     */
    public function getRoleSQL(): RoleSQL
    {
        return $this->getInstance(RoleSQL::class);
    }

    /**
     * @deprecated 4.1.25 Use EntityInfoService or EntityHierarchyService instead
     */
    public function getEntiteListe(): EntiteListe
    {
        return $this->getInstance(EntiteListe::class);
    }

    public function getConnecteurDefinitionFiles(): ConnecteurDefinitionFiles
    {
        return $this->getInstance(ConnecteurDefinitionFiles::class);
    }

    /**
     * @deprecated 4.1.27 Use FluxConnecteurListService or ConnecteurInfoService instead
     */
    public function getFluxEntiteSQL(): FluxEntiteSQL
    {
        return $this->getInstance(FluxEntiteSQL::class);
    }

    public function getFluxDefinitionFiles(): FluxDefinitionFiles
    {
        return $this->getInstance(FluxDefinitionFiles::class);
    }

    public function getManifestFactory()
    {
        return $this->getInstance(ManifestFactory::class);
    }

    public function getExtensions(): Extensions
    {
        return $this->getInstance(Extensions::class);
    }

    /**
     * @deprecated 4.1.27 Use Extensions instead
     */
    public function getExtensionSQL(): ExtensionSQL
    {
        return $this->getInstance(ExtensionSQL::class);
    }

    public function getLogger(): Logger
    {
        return $this->getInstance(Logger::class);
    }

    public function getSiteBase(): string
    {
        return $this->getObjectInstancier()->getInstance('site_base');
    }

    /**
     * @deprecated 4.1.27 Use LoginPageConfigurationService instead
     */
    public function getLoginPageConfiguration(): string
    {
        return $this->getInstance(LoginPageConfigurationService::class)->getConfiguration();
    }
}
