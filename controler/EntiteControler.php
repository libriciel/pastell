<?php

use ParagonIE\Halite\Alerts\CannotPerformOperation;
use ParagonIE\Halite\Alerts\InvalidDigestLength;
use ParagonIE\Halite\Alerts\InvalidKey;
use ParagonIE\Halite\Alerts\InvalidMessage;
use ParagonIE\Halite\Alerts\InvalidSalt;
use ParagonIE\Halite\Alerts\InvalidSignature;
use ParagonIE\Halite\Alerts\InvalidType;
use Pastell\Service\Agent\AgentImportService;
use Pastell\Service\Agent\AgentListService;
use Pastell\Service\Agent\GradeImportService;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Daemon\WorkerManagementService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntiteDeletionService;
use Pastell\Service\Entite\EntityCreationService;
use Pastell\Service\Entite\EntityExportService;
use Pastell\Service\Entite\EntityImportService;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\EntityType;
use Pastell\Service\Entite\EntityUpdateService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\FeatureToggle\CDGFeature;
use Pastell\Service\FeatureToggleService;
use Pastell\Service\ImportExportConfig\ExportConfigService;
use Pastell\Service\ImportExportConfig\ImportConfigService;
use Pastell\Service\Menu\MenuGaucheService;
use Pastell\Service\Utilisateur\RoleService;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;
use Pastell\Service\Utilisateur\UtilisateurExportService;
use Pastell\Service\Utilisateur\UtilisateurListService;

class EntiteControler extends PastellControler
{
    private const IMPORT_TAB_COLLECTIVITE = 'collectivités';
    private const IMPORT_TAB_AGENT = 'agents';
    private const IMPORT_TAB_GRADE = 'grades';

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function _beforeAction()
    {
        parent::_beforeAction();
        $id_e = $this->getPostOrGetInfo()->getInt('id_e', 0);
        if ($id_e !== RootEntity::ID_E) {
            $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        }
        $this->setNavigationInfo($id_e, 'Entite/detail');
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_DETAIL);
        $this->setEntiteMenuGauche($id_e);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
        $this->setViewParameter(
            'cdg_feature',
            $this->getInstance(FeatureToggleService::class)->isEnabled(CDGFeature::class)
        );
        $this->setDroitsDaemon($id_e);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function detailAction()
    {
        $id_e = $this->getGetInfo()->getInt('id_e', 0);

        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter(
            'has_many_collectivite',
            $this->getInstance(UtilisateurEntiteService::class)->hasSeveralEntities(
                (int)$this->getId_u(),
                DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
            )
        );
        $this->setViewParameter('info', $this->getInstance(EntityInfoService::class)->getInfo($id_e));

        if ($id_e !== RootEntity::ID_E) {
            $this->renderEntityDetail($id_e);
        } else {
            $this->renderEntityList();
        }
    }

    private function setPageTitle(string $title): void
    {
        if ($this->isViewParameter('id_e')) {
            $entity_info = $this->getInstance(EntityInfoService::class)
                ->getInfo((int)$this->getViewParameterByKey('id_e'));
            if ($entity_info) {
                $title = "{$entity_info['denomination']} - $title";
            }
        }
        $this->setViewParameter('page_title', $title);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function utilisateurAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $descendance = $recuperateur->get('descendance');
        $role = (string)$recuperateur->get('role');
        $search = (string)$recuperateur->get('search');
        $offset = $recuperateur->getInt('offset');
        $role_selected = $role ?: $recuperateur->get('role_selected');

        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);

        $utilisateurListService = $this->getInstance(UtilisateurListService::class);
        $this->setViewParameter('all_role', $this->getInstance(RoleService::class)->getAllRoleWithAucunDroit());
        $this->setDroitViewParameter($id_e, DroitService::DROIT_UTILISATEUR, DroitType::CREATION);
        $this->setViewParameter(
            'nb_utilisateur',
            $utilisateurListService->countByEntite($id_e, (bool)$descendance, $role, $search)
        );
        $this->setViewParameter(
            'liste_utilisateur',
            $utilisateurListService->getAllWithRolesAndAncestors($id_e, (bool)$descendance, $role, $search, $offset)
        );
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('role_selected', $role_selected);
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('search', $search);
        $this->setViewParameter('descendance', $descendance);

        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_UTILISATEUR);
        $this->setNavigationInfo($id_e, 'Entite/utilisateur');
        $this->setPageTitle('Liste des utilisateurs');
        $this->setViewParameter('template_milieu', 'UtilisateurList');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function exportUtilisateurAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $descendance = $recuperateur->get('descendance');
        $selected_role = (string)$recuperateur->get('role_selected');
        $search = (string)$recuperateur->get('search');

        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);

        $csv_lines = $this->getInstance(UtilisateurExportService::class)
            ->getCsvLines($id_e, (bool)$descendance, $selected_role, $search);

        $this->getInstance(CSVoutput::class)->send(
            "utilisateur-pastell-$id_e-$descendance-$selected_role-$search.csv",
            $csv_lines
        );
    }

    /**
     * @deprecated 4.1.27 Use detailAction() instead
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws Exception
     */
    public function detailEntite()
    {
        $id_e = $this->getGetInfo()->getInt('id_e', 0);
        if ($id_e === RootEntity::ID_E) {
            throw new Exception("L'entité 0 n'existe pas");
        }
        $this->renderEntityDetail($id_e);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    private function renderEntityDetail(int $id_e): void
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);

        try {
            $entity_extended_info = $this->getInstance(EntityInfoService::class)->getExtendedInfo($id_e);
        } catch (NotFoundException) {
            $this->setLastError("Cette entité n'existe pas ou n'existe plus.");
            $this->redirect('/Entite/detail');
        }
        $cdg_id_e = $entity_extended_info['cdg']['id_e'] ?? null;

        $this->setDroitViewParameter($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        $this->setViewParameter(
            'entite_lecture_cdg',
            $cdg_id_e !== null
                && $this->hasDroitFor((int)$cdg_id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE)
        );
        $this->setViewParameter('entiteExtendedInfo', $entity_extended_info);
        $this->setViewParameter(
            'is_supprimable',
            $this->getInstance(EntiteDeletionService::class)->canDelete($id_e)
        );
        $this->setViewParameter('id_e', $id_e);

        $this->setPageTitle('Informations');
        $this->setViewParameter('template_milieu', 'EntiteDetail');
        $this->renderDefault();
    }

    /**
     * @deprecated 4.1.27 Use UtilisateurEntiteService::hasSeveralEntities() instead
     */
    public function hasManyCollectivite()
    {
        return $this->getInstance(UtilisateurEntiteService::class)->hasSeveralEntities(
            (int)$this->getId_u(),
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
        );
    }

    /**
     * @deprecated 4.1.27 Use detailAction() instead
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function listEntite()
    {
        $this->renderEntityList();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    private function renderEntityList(): void
    {
        $recuperateur = $this->getGetInfo();
        $offset = $recuperateur->getInt('offset', 0);
        $search = (string)$recuperateur->get('search', '');

        $id_u = (int)$this->getId_u();
        $droit = DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE);

        $utilisateurEntiteService = $this->getInstance(UtilisateurEntiteService::class);
        if ($utilisateurEntiteService->hasRootAccess($id_u, $droit)) {
            $entityInfoService = $this->getInstance(EntityInfoService::class);
            $entity_list = $entityInfoService->getTopLevelEntities($offset, $search);
            $nb_entity = $entityInfoService->countTopLevelEntities($search);
        } else {
            $entity_list = $utilisateurEntiteService->getEntiteWithDenomination($id_u, $droit);
            $nb_entity = count($entity_list);
            if ($nb_entity === 1) {
                $this->redirect("/Entite/detail?id_e={$entity_list[0]['id_e']}");
            }
        }

        $this->setViewParameter('liste_collectivite', $entity_list);
        $this->setViewParameter('nbCollectivite', $nb_entity);
        $this->setViewParameter('search', $search);
        $this->setViewParameter('offset', $offset);
        $this->setRootDroitViewParameter(DroitService::DROIT_ENTITE, DroitType::EDITION);

        $this->setPageTitle('Entité Racine');
        $this->setViewParameter('template_milieu', 'EntiteList');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function exportAction()
    {
        $id_e = $this->getGetInfo()->getInt('id_e', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);

        $csv_lines = $this->getInstance(EntityExportService::class)->getChildrenCsvLines($id_e);

        $this->getInstance(CSVoutput::class)->send("entite-pastell-$id_e.csv", $csv_lines);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function importAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $onglet = $recuperateur->get('onglet');

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $onglet_content = [self::IMPORT_TAB_COLLECTIVITE => 'EntiteImportCollectivite'];
        if ($this->hasDroitFor(RootEntity::ID_E, DroitService::DROIT_ENTITE, DroitType::EDITION)) {
            $onglet_content[self::IMPORT_TAB_AGENT] = 'EntiteImportAgent';
            $onglet_content[self::IMPORT_TAB_GRADE] = 'EntiteImportGrade';
        }
        if (!array_key_exists($onglet, $onglet_content)) {
            $onglet = self::IMPORT_TAB_COLLECTIVITE;
        }

        $entityInfoService = $this->getInstance(EntityInfoService::class);
        if ($onglet === self::IMPORT_TAB_COLLECTIVITE) {
            $this->setViewParameter(
                'allCDG',
                $entityInfoService->getAllByType(EntityType::CENTRE_DE_GESTION->value)
            );
            $this->setViewParameter('cdg_selected', false);
        }
        $this->setViewParameter('entite_info', $entityInfoService->getInfo($id_e));
        $this->setViewParameter('onglet_tab', array_keys($onglet_content));
        $this->setViewParameter('onglet', $onglet);
        $this->setViewParameter('template_onglet', $onglet_content[$onglet]);
        $this->setViewParameter('id_e', $id_e);

        $this->setViewParameter('page_title', 'Importer (fichier CSV)');
        $this->setViewParameter('template_milieu', 'EntiteImport');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function editionAction()
    {
        $recuperateur = $this->getGetInfo();
        $entite_mere = $recuperateur->getInt('entite_mere', 0);
        $id_e = $recuperateur->getInt('id_e', 0);

        if ($entite_mere) {
            $this->checkDroitFor($entite_mere, DroitService::DROIT_ENTITE, DroitType::EDITION);
        }
        if ($id_e) {
            $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        }
        if ($entite_mere === RootEntity::ID_E && $id_e === RootEntity::ID_E) {
            $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ENTITE, DroitType::EDITION);
        }

        $entityInfoService = $this->getInstance(EntityInfoService::class);
        if ($id_e) {
            $entity_info = $entityInfoService->getInfo($id_e);
            $entity_info['centre_de_gestion'] = $entityInfoService->getCentreDeGestion($id_e);
            $page_title = "Modification de {$entity_info['denomination']}";
        } elseif ($entite_mere) {
            $entity_info = $this->getEntiteInfoFromLastError();
            $parent_info = $entityInfoService->getInfo($entite_mere);
            $this->setViewParameter('infoMere', $parent_info);
            $page_title = "Ajout d'une entité fille pour {$parent_info['denomination']}";
        } else {
            $entity_info = $this->getEntiteInfoFromLastError();
            $page_title = "Ajout d'une entité";
        }
        $this->setViewParameter('infoEntite', $entity_info);
        $this->setViewParameter('cdg_selected', $entity_info['centre_de_gestion']);
        $this->setViewParameter(
            'allCDG',
            $entityInfoService->getAllByType(EntityType::CENTRE_DE_GESTION->value)
        );
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('entite_mere', $entite_mere);

        $this->setViewParameter('page_title', $page_title);
        $this->setViewParameter('template_milieu', 'EntiteEdition');
        $this->renderDefault();
    }

    private function getEntiteInfoFromLastError(): array
    {
        $field_list = [
            'type',
            'denomination',
            'siren',
            'entite_mere',
            'id_e',
            'has_ged',
            'has_archivage',
            'centre_de_gestion',
        ];
        $entity_info = [];
        foreach ($field_list as $field) {
            $entity_info[$field] = $this->getLastError()->getLastInput($field);
        }
        return $entity_info;
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function choixAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_d = $recuperateur->get('id_d');
        $id_e = $recuperateur->get('id_e');
        $action = $recuperateur->get('action');
        $type = (string)$recuperateur->get('type', EntityType::COLLECTIVITE->value);

        $entity_list = $this->getInstance(EntityInfoService::class)->getAllByType($type);
        if (!$entity_list) {
            $this->setLastError("Aucune entité ($type) n'est disponible pour cette action");
            $this->redirect("/Document/detail?id_e=$id_e&id_d=$id_d");
        }

        $this->setViewParameter('id_d', $id_d);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('action', $action);
        $this->setViewParameter('type', $type);
        $this->setViewParameter('liste', $entity_list);

        $this->setViewParameter('page_title', 'Veuillez choisir le ou les destinataires du document ');
        $this->setViewParameter('template_milieu', 'EntiteChoix');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doEditionAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $name = (string)$recuperateur->get('denomination');
        $siren = (string)$recuperateur->get('siren');
        $entite_mere = $recuperateur->getInt('entite_mere', 0);
        $type = EntityType::COLLECTIVITE->value;
        $cdg = 0;
        if ($this->getViewParameterByKey('cdg_feature')) {
            $type = $recuperateur->get('type');
            $cdg = $recuperateur->getInt('centre_de_gestion', 0);
        }

        if ($id_e) {
            $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        }
        $this->checkDroitFor($entite_mere, DroitService::DROIT_ENTITE, DroitType::EDITION);

        try {
            if ($id_e) {
                $this->getInstance(EntityUpdateService::class)
                    ->update($id_e, $name, $siren, $type, $entite_mere, $cdg);
            } else {
                $id_e = $this->getInstance(EntityCreationService::class)
                    ->create($name, $siren, $type, $entite_mere, $cdg);
            }
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Entite/edition?id_e=$id_e&entite_mere=$entite_mere");
        }

        $this->getLastError()->deleteLastInput();
        $this->redirect("/Entite/detail?id_e=$id_e");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function agentsAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $offset = $recuperateur->getInt('offset', 0);
        $page = $recuperateur->getInt('page', 0);
        $search = (string)$recuperateur->get('search');

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);

        $agentListService = $this->getInstance(AgentListService::class);
        $this->setViewParameter('nbAgent', $agentListService->count($id_e, $search));
        $this->setViewParameter('listAgent', $agentListService->getList($id_e, $search, $offset));
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('page', $page);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('search', $search);

        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_AGENTS);
        $this->setNavigationInfo($id_e, 'Entite/agents');
        $this->setPageTitle('Agents');
        $this->setViewParameter('template_milieu', 'AgentList');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function connecteurAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $global = $recuperateur->getInt('global', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);

        $connecteurInfoService = $this->getInstance(ConnecteurInfoService::class);
        $connecteurDefinitionFiles = $this->getInstance(ConnecteurDefinitionFiles::class);
        if ($global) {
            $this->setViewParameter('all_connecteur', $connecteurInfoService->getGlobalByEntity($id_e));
            $this->setViewParameter('all_connecteur_definition', $connecteurDefinitionFiles->getAllConnecteursGlobaux());
            $menu_gauche_select = MenuGaucheService::ENTITE_CONNECTEUR_GLOBAL;
            $page_title = 'Liste des connecteurs globaux';
        } else {
            $this->setViewParameter('all_connecteur', $connecteurInfoService->getLocalByEntity($id_e));
            $this->setViewParameter(
                'all_connecteur_definition',
                $connecteurDefinitionFiles->getAllConnecteursEntite($id_e === RootEntity::ID_E)
            );
            $menu_gauche_select = MenuGaucheService::ENTITE_CONNECTEUR_LOCAL;
            $page_title = 'Liste des connecteurs';
        }
        $this->setDroitViewParameter($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('global', $global);

        $this->setMenuGaucheSelect($menu_gauche_select);
        $this->setNavigationInfo($id_e, "Entite/connecteur?global=$global");
        $this->setPageTitle($page_title);
        $this->setViewParameter('template_milieu', 'ConnecteurList');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function supprimerAction()
    {
        $id_e = $this->getGetInfo()->getInt('id_e', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $entity_info = $this->getInstance(EntityInfoService::class)->getInfo($id_e);
        try {
            $this->getInstance(EntiteDeletionService::class)->delete($id_e);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Entite/detail?id_e=$id_e");
        }

        $this->setLastMessage("L'entité « {$entity_info['denomination']} » a été supprimée");
        $this->redirect("/Entite/detail?id_e={$entity_info['entite_mere']}");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function activerAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $active = (bool)$recuperateur->getInt('active', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $this->getInstance(EntityUpdateService::class)->setActive($id_e, $active);

        if ($active) {
            $entity_info = $this->getInstance(EntityInfoService::class)->getInfo($id_e);
            $this->setLastMessage("L'entité «{$entity_info['denomination']}» est désormais active");
        }
        $this->redirect("/Entite/detail?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function importAgentAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $delete_all = (bool)$recuperateur->get('delete_all');

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $fileUploader = $this->getInstance(FileUploader::class);
        $file_path = $fileUploader->getFilePath('csv_agent');
        if (!$file_path) {
            $this->setLastError('Impossible de lire le fichier : ' . $fileUploader->getLastError());
            $this->redirect('/Entite/import?onglet=' . self::IMPORT_TAB_AGENT);
        }

        $nb_agent = $this->getInstance(AgentImportService::class)->import($file_path, $id_e, $delete_all);

        $this->setLastMessage("$nb_agent agents ont été créés");
        $this->redirect('/Entite/import?onglet=' . self::IMPORT_TAB_AGENT . "&id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doImportAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $centre_de_gestion = $recuperateur->getInt('centre_de_gestion');

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $file_path = $this->getInstance(FileUploader::class)->getFilePath('csv_col');
        if (!$file_path) {
            $this->setLastError('Impossible de lire le fichier');
            $this->redirect("/Entite/import?id_e=$id_e");
        }

        try {
            $nb_entity = $this->getInstance(EntityImportService::class)
                ->import($file_path, $id_e, $centre_de_gestion);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Entite/import?id_e=$id_e");
        }

        if ($nb_entity > 1) {
            $this->setLastMessage("$nb_entity collectivités ont été créées");
        } else {
            $this->setLastMessage("$nb_entity collectivité a été créée");
        }
        $this->redirect("/Entite/detail?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function importGradeAction(): void
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $fileUploader = $this->getInstance(FileUploader::class);
        $file_path = $fileUploader->getFilePath('csv_grade');
        if (!$file_path) {
            $this->setLastError('Impossible de lire le fichier : ' . $fileUploader->getLastError());
            $this->redirect('/Entite/import?onglet=' . self::IMPORT_TAB_GRADE);
        }

        $nb_grade = $this->getInstance(GradeImportService::class)->import($file_path);

        $this->setLastMessage("$nb_grade grades ont été importés");
        $this->redirect('/Entite/import?onglet=' . self::IMPORT_TAB_GRADE);
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function exportConfigAction(): void
    {
        $id_e = $this->getGetInfo()->getInt('id_e', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $this->setViewParameter('id_e', $id_e);

        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_EXPORT_CONFIG);
        $this->setNavigationInfo($id_e, 'Entite/exportConfig');
        $this->setPageTitle('Export de la configuration');
        $this->setViewParameter('template_milieu', 'EntiteExportConfig');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function importConfigAction(): void
    {
        $id_e = $this->getGetInfo()->getInt('id_e', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $this->setViewParameter('id_e', $id_e);

        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_IMPORT_CONFIG);
        $this->setNavigationInfo($id_e, 'Entite/importConfig');
        $this->setPageTitle('Import de la configuration');
        $this->setViewParameter('template_milieu', 'EntiteImportConfig');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws Exception
     */
    public function exportConfigVerifAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $options = $this->getExportConfigOptions($recuperateur);

        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $exportConfigService = $this->getInstance(ExportConfigService::class);
        $export_info = $exportConfigService->getInfo($id_e, $options);
        $password = $exportConfigService->generatePassword($id_e);

        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('password', $password);
        $this->setViewParameter('exportInfo', $export_info);
        $this->setViewParameter('options', $options);

        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_EXPORT_CONFIG);
        $this->setNavigationInfo($id_e, 'Entite/exportConfig');
        $this->setPageTitle("Vérification de l'export de la configuration");
        $this->setViewParameter('template_milieu', 'EntiteExportConfigVerif');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws JsonException
     * @throws CannotPerformOperation
     * @throws InvalidDigestLength
     * @throws InvalidKey
     * @throws InvalidMessage
     * @throws InvalidSalt
     * @throws InvalidType
     * @throws Exception
     */
    public function doExportConfigAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $options = $this->getExportConfigOptions($recuperateur);

        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        try {
            $encrypted_export = $this->getInstance(ExportConfigService::class)
                ->getEncryptedExportedFile($id_e, $options);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Entite/exportConfig?id_e=$id_e");
        }

        $this->getInstance(SendFileToBrowser::class)
            ->sendData($encrypted_export, 'export.json', 'application/json');
    }

    private function getExportConfigOptions(Recuperateur $recuperateur): array
    {
        $options = [];
        foreach (array_keys(ExportConfigService::getOptions()) as $option_id) {
            $options[$option_id] = $recuperateur->get($option_id);
        }
        return $options;
    }

    /**
     * @throws DonneesFormulaireException
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws CannotPerformOperation
     * @throws InvalidDigestLength
     * @throws InvalidKey
     * @throws InvalidSalt
     * @throws InvalidSignature
     * @throws InvalidType
     * @throws Exception
     */
    public function doImportConfigAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $password = (string)$recuperateur->get('password');

        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $file_content = (string)$this->getInstance(FileUploader::class)->getFileContent('pser');
        $importConfigService = $this->getInstance(ImportConfigService::class);
        try {
            $importConfigService->importEncrypted($file_content, $password, $id_e);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Entite/importConfig?id_e=$id_e");
        }

        $this->setLastMessage(
            'Les données ont été importées<br/>' . implode('<br/>', $importConfigService->getLastErrors())
        );
        $this->redirect("/Entite/detail?id_e=$id_e");
    }


    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function daemonAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e', 0);

        $this->daemonData();
        $this->setViewParameter('page_url', 'index');
        $this->setViewParameter('twigTemplate', 'daemon/entity/index.html.twig');
        $this->setViewParameter('page_title', 'Gestionnaire de tâches local');
        $this->setNavigationInfo($id_e, 'Entite/daemon');
        $this->renderDefault();
    }


    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function daemonContentAction(): void
    {
        $this->daemonData();
        $this->setViewParameter('twigTemplate', 'daemon/entity/index_content.html.twig');
        header('Content-type: text/html; charset=utf-8;');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function daemonData(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $this->checkDroitFor($id_e, DroitService::DROIT_DAEMON, DroitType::LECTURE);
        $this->setViewParameter('id_e', $id_e);
        $this->setDroitsDaemon($id_e);

        $daemon = $this->resolveDaemonForEntity($id_e);
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_DAEMON);
        $this->setViewParameter(
            'nb_worker_actif',
            $this->getInstance(WorkerManagementService::class)->countActiveForDaemon($daemon->id_daemon)
        );
        $this->setViewParameter('job_stat_info', $this->getJobQueueSQL()->getStatInfoForDaemon($daemon->id_daemon));
        $this->setViewParameter('sub_title', 'Liste de tous les travaux');
        $this->setViewParameter('return_url', "Entite/daemon?id_e=$daemon->id_e");
        $job_list = $this->getJobQueueSQL()->getJobsByDaemon($daemon->id_daemon, 20, 0);
        $this->setViewParameter('job_list', $job_list);
        $this->setViewParameter('daemon', $daemon);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function daemonUnlockAllAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $this->checkDroitFor($id_e, DroitService::DROIT_DAEMON, DroitType::EDITION);
        $daemon = $this->resolveDaemonForEntity($id_e);
        $this->getInstance(WorkerManagementService::class)->cleanAll();
        $this->getJobQueueSQL()->unlockAll($daemon->id_daemon);
        $this->redirect('Entite/daemon?id_e=' . $id_e);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function jobAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $this->checkDroitFor($id_e, DroitService::DROIT_DAEMON, DroitType::LECTURE);
        $daemon = $this->resolveDaemonForEntity($id_e);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('twigTemplate', 'daemon/entity/job.html.twig');
        $this->setViewParameter('page_title', 'Gestionnaire de tâches local');
        $filtre = $recuperateur->get('filtre', '');

        $sub_title = '';
        $this->setNavigationInfo($id_e, 'Entite/job');
        if ($filtre) {
            $this->setViewParameter('page_url', "job?filtre=$filtre");
            switch ($filtre) {
                case 'actif':
                    $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_JOB_ACTIF);
                    $sub_title = 'Liste des travaux actifs';
                    break;
                case 'lock':
                    $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_JOB_LOCK);
                    $sub_title = 'Liste des travaux suspendus';
                    break;
                case 'wait':
                    $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_JOB_WAIT);
                    $sub_title = 'Liste des travaux en retard';
                    break;
                default:
                    $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_JOB);
            }
        } else {
            $sub_title = 'Liste de tous les travaux';
            $this->setViewParameter('page_url', 'job');
            $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_JOB);
        }
        $this->setViewParameter('sub_title', $sub_title);
        $this->setViewParameter('unlock_all_action', 'app.legacy.entite_daemonUnlockAll');

        $this->setViewParameter('offset', $recuperateur->getInt('offset', 0));
        $this->setViewParameter('limit', 50);
        $this->setViewParameter('filtre', $filtre);
        $this->setViewParameter('id_e', $id_e);

        $this->setViewParameter(
            'return_url',
            "Entite/job?filtre=$filtre&offset=" . $this->getViewParameterByKey('offset') . "&id_e=$id_e"
        );

        $this->setViewParameter('count', $this->getJobQueueSQL()->getNbJob($filtre, $daemon->id_daemon));
        $this->setViewParameter(
            'job_list',
            $this->getJobQueueSQL()->getFilteredJobList(
                $this->getViewParameterByKey('limit'),
                $this->getViewParameterByKey('offset'),
                $filtre,
                $daemon->id_daemon
            )
        );

        $this->renderDefault();
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function daemonAdminAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $this->checkDroitFor($id_e, DroitService::DROIT_DAEMON, DroitType::EDITION);
        $daemon = $this->resolveDaemonForEntity($id_e);

        $daemon_admin_email = $this->getDaemonManager()->getAdminEmails($daemon->id_daemon);
        $this->setNavigationInfo($id_e, 'Entite/daemonAdmin');
        $this->setViewParameter('page_title', 'Administration du gestionnaire de tâches');
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('daemon_admin_email', implode(',', $daemon_admin_email));
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_DAEMON_ADMIN);
        $this->setViewParameter('template_milieu', 'EntiteDaemonAdmin');
        $this->setViewParameter('daemon_late_jobs_threshold', $daemon->late_jobs_threshold);
        $this->renderDefault();
    }

    /**
     * @throws UnrecoverableException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doDaemonAdminAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $this->checkDroitFor($id_e, DroitService::DROIT_DAEMON, DroitType::EDITION);
        $daemon = $this->resolveDaemonForEntity($id_e);
        $this->setViewParameter('id_e', $id_e);

        $recuperateur = $this->getPostInfo();
        $daemon_admin_email = $recuperateur->get('daemon_admin_email', '');
        if ($daemon_admin_email === '') {
            $this->setLastError('L\'email de l\'administrateur du gestionnaire de tâches est requis');
            $this->redirect("Entite/daemonAdmin?id_e=$id_e");
        }
        $daemon_late_jobs_threshold = $recuperateur->get('daemon_late_jobs_threshold', 1);
        try {
            $this->getDaemonManager()->setAdminEmails($daemon->id_daemon, $daemon_admin_email);
            $this->getDaemonManager()->setLateJobsThreshold($daemon->id_daemon, $daemon_late_jobs_threshold);
            $this->setLastMessage('Les paramètres ont été mises à jour.');
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
        }
        $this->redirect("Entite/daemonAdmin?id_e=$id_e");
    }

    private function resolveDaemonForEntity(int $id_e): Daemon
    {
        $daemon = $id_e === RootEntity::ID_E ?
            $this->getDaemonSQL()->getGlobalDaemon() :
            $this->getDaemonSQL()->getDaemonByEntity($id_e);
        if ($daemon === null) {
            $this->setLastError('Aucun gestionnaire de tâches lié à cette entité.');
            $this->redirect("Entite/detail?id_e=$id_e");
        }
        return $daemon;
    }
}
