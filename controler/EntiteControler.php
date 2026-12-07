<?php

use Pastell\Service\Agent\AgentImportService;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Crypto;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntiteDeletionService;
use Pastell\Service\Entite\EntityCreationService;
use Pastell\Service\Entite\EntityHierarchyService;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\EntityType;
use Pastell\Service\Entite\EntityUpdateService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\FeatureToggle\CDGFeature;
use Pastell\Service\FeatureToggle\DisplayConnecteurEntiteRacine;
use Pastell\Service\FeatureToggleService;
use Pastell\Service\ImportExportConfig\ExportConfigService;
use Pastell\Service\ImportExportConfig\ImportConfigService;
use Pastell\Service\Menu\MenuGaucheService;
use Pastell\Service\Utilisateur\RoleService;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;
use Pastell\Service\Utilisateur\UtilisateurListService;
use Symfony\Component\Security\Csrf\TokenGenerator\UriSafeTokenGenerator;

class EntiteControler extends PastellControler
{
    public function _beforeAction()
    {
        parent::_beforeAction();
        $id_e = $this->getPostOrGetInfo()->getInt('id_e', 0);
        if ($id_e != RootEntity::ID_E) {
            $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        }
        $this->setNavigationInfo($id_e, 'Entite/detail');
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_DETAIL);
        $this->setEntiteMenuGauche($id_e);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
        $this->setViewParameter(
            'cdg_feature',
            $this->getObjectInstancier()
                ->getInstance(FeatureToggleService::class)
                ->isEnabled(CDGFeature::class)
        );
    }

    /**
     * @throws Exception
     */
    public function detailAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $this->setViewParameter('id_e', $recuperateur->getInt('id_e', 0));

        $this->setViewParameter('has_many_collectivite', $this->hasManyCollectivite());
        $this->setViewParameter('info', $this->getInstance(EntityInfoService::class)->getInfo((int)$this->getViewParameterByKey('id_e')));

        if ($this->getViewParameterByKey('id_e')) {
            $this->detailEntite();
        } else {
            $this->listEntite();
        }
    }

    private function setPageTitle($texte)
    {
        if ($this->isViewParameter('id_e')) {
            $entite_info = $this->getInstance(EntityInfoService::class)->getInfo((int)$this->getViewParameterByKey('id_e'));

            if ($entite_info) {
                $texte = $entite_info['denomination'] . " - $texte ";
            }
        }
        $this->setViewParameter('page_title', $texte);
    }

    public function utilisateurAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $descendance = $recuperateur->get('descendance');
        $role = (string) $recuperateur->get('role');
        $search = (string) $recuperateur->get('search');
        $offset = $recuperateur->getInt('offset');
        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);

        $all_role = $this->getInstance(RoleService::class)->getAllRole();
        $all_role[] = ['role' => DroitService::AUCUN_DROIT, 'libelle' => DroitService::AUCUN_DROIT];

        $this->setViewParameter('all_role', $all_role);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_UTILISATEUR, DroitType::CREATION);

        $this->setViewParameter(
            'nb_utilisateur',
            $this->getInstance(UtilisateurListService::class)->countByEntite($id_e, (bool) $descendance, $role, $search)
        );
        $listeUtilisateur = $this->getInstance(UtilisateurListService::class)
            ->getAllWithRoles($id_e, (bool) $descendance, $role, $search, $offset);
        $entityHierarchyService = $this->getInstance(EntityHierarchyService::class);
        foreach ($listeUtilisateur as $key => $utilisateur) {
            foreach ($utilisateur['all_role'] as $j => $userRole) {
                $listeUtilisateur[$key]['all_role'][$j]['ancetre'] =
                    $entityHierarchyService->getAncestorDenominations((int)$userRole['entite_mere']);
            }
        }
        $this->setViewParameter('liste_utilisateur', $listeUtilisateur);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('role_selected', !empty($role) ? $role : $recuperateur->get('role_selected'));
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('search', $search);
        $this->setViewParameter('descendance', $descendance);

        $this->setViewParameter('template_milieu', 'UtilisateurList');
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_UTILISATEUR);
        $this->setNavigationInfo($id_e, 'Entite/utilisateur');
        $this->setPageTitle('Liste des utilisateurs');
        $this->renderDefault();
    }

    public function exportUtilisateurAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $descendance = $recuperateur->get('descendance');
        $selected_role = (string) $recuperateur->get('role_selected');
        $search = (string) $recuperateur->get('search');

        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);

        $result = [];
        $result[] = ["id_u", "login", "prénom", "nom", "email", "collectivité de base", "id_e", "rôles"];

        $allUtilisateur = $this->getInstance(UtilisateurListService::class)
            ->getAllWithRoles($id_e, (bool) $descendance, $selected_role, $search, 0, null);
        foreach ($allUtilisateur as $i => $user) {
            $r = [];
            foreach ($user['all_role'] as $role) {
                $r[] = ($role['libelle'] ?: "Aucun droit") . " - " . ($role['denomination'] ?: RootEntity::DENOMINATION);
            }
            $user['all_role'] = implode(",", $r);
            $result[] = [
                $user['id_u'],
                $user['login'],
                $user['prenom'],
                $user['nom'],
                $user['email'],
                $user['denomination'] ?: RootEntity::DENOMINATION,
                $user['id_e'],
                $user['all_role']
            ];
        }

        $filename = "utilisateur-pastell-$id_e-$descendance-$selected_role-$search.csv";

        /** @var CSVoutput $csvOutput */
        $csvOutput = $this->getInstance(CSVoutput::class);
        $csvOutput->send($filename, $result);
    }

    /**
     * @throws Exception
     */
    public function detailEntite()
    {
        $id_e = $this->getGetInfo()->getInt('id_e', 0);
        if (!$id_e) {
            throw new Exception("L'entité 0 n'existe pas");
        }
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $entite_info = $this->getInstance(EntityInfoService::class)->getInfo($id_e);
        if (!$entite_info) {
            $this->setLastError("Cette entité n'existe pas ou n'existe plus.");
            $this->redirect("/Entite/detail");
        }

        $this->setDroitViewParameter($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        $this->setViewParameter(
            'entite_lecture_cdg',
            isset($entite_info['cdg']['id_e']) && $this->hasDroitFor(
                $entite_info['cdg']['id_e'],
                DroitService::DROIT_ENTITE,
                DroitType::LECTURE
            )
        );
        $this->setViewParameter('entiteExtendedInfo', $this->getInstance(EntityInfoService::class)->getExtendedInfo($id_e));
        $canDelete = $this->getInstance(EntiteDeletionService::class)->canDelete($id_e);
        $this->setViewParameter('is_supprimable', $canDelete);

        $this->setPageTitle("Informations");

        $this->setViewParameter('template_milieu', "EntiteDetail");
        $this->setViewParameter('id_e', $id_e);
        $this->renderDefault();
    }

    public function hasManyCollectivite()
    {
        $liste_collectivite = $this->getInstance(UtilisateurEntiteService::class)->getEntiteWithDenomination(
            $this->getId_u(),
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
        );
        $nbCollectivite = count($liste_collectivite);
        if ($nbCollectivite == 1) {
            return ($liste_collectivite[0]['id_e'] == RootEntity::ID_E);
        }
        return true;
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function listEntite()
    {
        $recuperateur = $this->getGetInfo();
        $offset = $recuperateur->getInt('offset', 0);
        $search = (string) $recuperateur->get('search', '');

        $liste_collectivite = $this->getInstance(UtilisateurEntiteService::class)->getEntiteWithDenomination(
            $this->getId_u(),
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE)
        );
        $nbCollectivite = count($liste_collectivite);

        if ($nbCollectivite === 1 && $liste_collectivite[0]['id_e'] != RootEntity::ID_E) {
            $this->redirect("/Entite/detail?id_e=" . $liste_collectivite[0]['id_e']);
        }
        if ($nbCollectivite >= 1 && $liste_collectivite[0]['id_e'] == RootEntity::ID_E) {
            $liste_collectivite = $this->getInstance(EntityInfoService::class)->getTopLevelEntities($offset, $search);
            $nbCollectivite = $this->getInstance(EntityInfoService::class)->countTopLevelEntities($search);
        }
        $this->setViewParameter('liste_collectivite', $liste_collectivite);
        $this->setViewParameter('nbCollectivite', $nbCollectivite);
        $this->setViewParameter('search', $search);
        $this->setViewParameter('offset', $offset);

        $this->setRootDroitViewParameter(DroitService::DROIT_ENTITE, DroitType::EDITION);
        $this->setPageTitle("Entité Racine");
        $this->setViewParameter('template_milieu', "EntiteList");
        $this->renderDefault();
    }

    public function exportAction()
    {
        $id_e = $this->getGetInfo()->getInt('id_e', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);

        $entite_list = $this->getInstance(EntityHierarchyService::class)->getChildren($id_e);
        $result = [
            [
                "ID_E",
                "SIREN",
                "DENOMINATION",
                "TYPE",
                "DATE INSCRIPTION",
                "ACTIVE",
                "CENTRE DE GESTION"
            ]
        ];

        foreach ($entite_list as $i => $entite_info) {
            $result[] = [
                $entite_info['id_e'],
                $entite_info['siren'],
                $entite_info['denomination'],
                $entite_info['type'],
                $entite_info['date_inscription'],
                $entite_info['is_active'],
                $entite_info['centre_de_gestion'],
            ];
        }

        $filename = "entite-pastell-$id_e.csv";

        /** @var CSVoutput $csvOutput */
        $csvOutput = $this->getInstance(CSVoutput::class);
        $csvOutput->send($filename, $result);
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
        $this->setViewParameter('entite_info', $this->getInstance(EntityInfoService::class)->getInfo($id_e));
        $this->setViewParameter('template_milieu', "EntiteImport");
        $this->setViewParameter('page_title', "Importer (fichier CSV)");

        if ($onglet === "collectivités") {
            $this->setViewParameter('allCDG', $this->getInstance(EntityInfoService::class)->getAllByType(EntityType::CENTRE_DE_GESTION->value));
            $this->setViewParameter('cdg_selected', false);
        }

        $onglet_content["collectivités"] = "EntiteImportCollectivite";
        if ($this->hasDroitFor(RootEntity::ID_E, DroitService::DROIT_ENTITE, DroitType::EDITION)) {
            $onglet_content["agents"] = "EntiteImportAgent";
            $onglet_content["grades"] = "EntiteImportGrade";
        }

        if (!array_key_exists($onglet, $onglet_content)) {
            $onglet = "collectivités";
        }

        $this->setViewParameter('onglet_tab', array_keys($onglet_content));
        $this->setViewParameter('onglet', $onglet);
        $this->setViewParameter('template_onglet', $onglet_content[$onglet]);
        $this->setViewParameter('id_e', $id_e);
        $this->renderDefault();
    }

    public function editionAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $entite_mere = (int)$recuperateur->getInt('entite_mere', 0);
        $id_e = (int)$recuperateur->getInt('id_e', 0);
        if ($entite_mere) {
            $this->checkDroitFor($entite_mere, DroitService::DROIT_ENTITE, DroitType::EDITION);
        }
        if ($id_e) {
            $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        }
        if ($entite_mere === RootEntity::ID_E && $id_e === RootEntity::ID_E) {
            $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ENTITE, DroitType::EDITION);
        }

        if ($id_e) {
            $infoEntite = $this->getInstance(EntityInfoService::class)->getInfo($id_e);
            $infoEntite['centre_de_gestion'] = $this->getInstance(EntityInfoService::class)->getCentreDeGestion($id_e);
            $this->setViewParameter('page_title', "Modification de " . $infoEntite['denomination']);
        } else {
            $infoEntite = $this->getEntiteInfoFromLastError();
            if ($entite_mere) {
                $this->setViewParameter('infoMere', $this->getInstance(EntityInfoService::class)->getInfo($entite_mere));
                $this->setViewParameter(
                    'page_title',
                    "Ajout d'une entité fille pour " . $this->getViewParameterByKey('infoMere')['denomination']
                );
            } else {
                $this->setViewParameter('page_title', "Ajout d'une entité");
            }
        }
        $this->setViewParameter('infoEntite', $infoEntite);
        $this->setViewParameter('cdg_selected', $infoEntite['centre_de_gestion']);
        $this->setViewParameter('allCDG', $this->getInstance(EntityInfoService::class)->getAllByType(EntityType::CENTRE_DE_GESTION->value));
        $this->setViewParameter('template_milieu', "EntiteEdition");
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('entite_mere', $entite_mere);
        $this->renderDefault();
    }

    private function getEntiteInfoFromLastError()
    {
        $field_list = [
            "type",
            "denomination",
            "siren",
            "entite_mere",
            "id_e",
            "has_ged",
            "has_archivage",
            "centre_de_gestion"
        ];
        $infoEntite = [];
        foreach ($field_list as $field) {
            $infoEntite[$field] = $this->getLastError()->getLastInput($field);
        }
        return $infoEntite;
    }


    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function choixAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $this->setViewParameter('id_d', $recuperateur->get('id_d'));
        $this->setViewParameter('id_e', $recuperateur->get('id_e'));
        $this->setViewParameter('action', $recuperateur->get('action'));
        $this->setViewParameter('type', (string) $recuperateur->get('type', EntityType::COLLECTIVITE->value));
        $this->setViewParameter('liste', $this->getInstance(EntityInfoService::class)->getAllByType($this->getViewParameterByKey('type')));

        if (!$this->getViewParameterByKey('liste')) {
            $this->setLastError(
                "Aucune entité ({$this->getViewParameterByKey('type')}) n'est disponible pour cette action"
            );
            $this->redirect(
                "/Document/detail?id_e={$this->getViewParameterByKey('id_e')}&id_d={$this->getViewParameterByKey('id_d')}"
            );
        }
        $this->setViewParameter('page_title', "Veuillez choisir le ou les destinataires du document ");
        $this->setViewParameter('template_milieu', "EntiteChoix");
        $this->renderDefault();
    }

    /**
     * @throws UnrecoverableException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doEditionAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $name = $recuperateur->get('denomination');
        $siren = $recuperateur->get('siren');
        $entite_mere = $recuperateur->getInt('entite_mere', 0);
        $type = EntityType::COLLECTIVITE->value;
        $cdg = 0;

        if ($this->getViewParameterByKey('cdg_feature')) {
            $type = $recuperateur->get('type');
            $cdg = $recuperateur->getInt('centre_de_gestion', 0);
        }

        try {
            // Ajout du controle des droits qui ne se fait plus sur la function "edition" commune aux APIs et à la console Pastell
            if ($id_e) {
                $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
            }
            $this->checkDroitFor($entite_mere, DroitService::DROIT_ENTITE, DroitType::EDITION);

            if ($id_e) {
                $this->getInstance(EntityUpdateService::class)->update(
                    $id_e,
                    $name,
                    $siren,
                    $type,
                    $entite_mere,
                    $cdg,
                );
            } else {
                $id_e = $this->getInstance(EntityCreationService::class)->create(
                    $name,
                    $siren,
                    $type,
                    $entite_mere,
                    $cdg,
                );
            }
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Entite/edition?id_e=$id_e&entite_mere=$entite_mere");
        }

        $this->getLastError()->deleteLastInput();
        $this->redirect("/Entite/detail?id_e=$id_e");
    }

    public function agentsAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $id_e = $recuperateur->getInt('id_e', 0);
        $offset = $recuperateur->getInt('offset', 0);
        $page = $recuperateur->getInt('page', 0);
        $search = $recuperateur->get('search');

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);

        /** @var AgentSQL $agentSQL */
        $agentSQL = $this->getInstance(AgentSQL::class);

        if ($id_e) {
            $siren = $this->getInstance(EntityInfoService::class)->getInfo($id_e)['siren'];
            $this->setViewParameter('nbAgent', $agentSQL->getNbAgent($siren, $search));
            $this->setViewParameter('listAgent', $agentSQL->getBySiren($siren, $offset, $search));
        } else {
            $this->setViewParameter('nbAgent', $agentSQL->getNbAllAgent($search));
            $this->setViewParameter('listAgent', $agentSQL->getAllAgent($search, $offset));
        }
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('page', $page);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('search', $search);
        $this->setPageTitle("Agents");
        $this->setNavigationInfo($id_e, 'Entite/agents');
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_AGENTS);
        $this->setViewParameter('template_milieu', "AgentList");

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
        if ($id_e === RootEntity::ID_E && !$this->getInstance(DisplayConnecteurEntiteRacine::class)->isEnabled()) {
            $global = 1;
        }
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('global', $global);
        if ($global) {
            $this->setViewParameter('all_connecteur', $this->getInstance(ConnecteurInfoService::class)->getGlobalByEntity($id_e));
            $this->setViewParameter(
                'all_connecteur_definition',
                $this->getObjectInstancier()->getInstance(ConnecteurDefinitionFiles::class)->getAllGlobal()
            );
        } else {
            $this->setViewParameter('all_connecteur', $this->getInstance(ConnecteurInfoService::class)->getLocalByEntity($id_e));
            $this->setViewParameter(
                'all_connecteur_definition',
                $this->getObjectInstancier()->getInstance(ConnecteurDefinitionFiles::class)->getAll()
            );
        }
        $this->setViewParameter('template_milieu', 'ConnecteurList');
        $this->setPageTitle('Liste des connecteurs' . ($global ? ' globaux' : ''));
        $this->setNavigationInfo($id_e, "Entite/connecteur?global=$global");
        $this->setMenuGaucheSelect($global ? MenuGaucheService::ENTITE_CONNECTEUR_GLOBAL : MenuGaucheService::ENTITE_CONNECTEUR_LOCAL);
        $this->renderDefault();
    }

    public function supprimerAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $id_e = $recuperateur->getInt('id_e', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        $entiteDeletionService = $this->getInstance(EntiteDeletionService::class);

        $canDelete = $entiteDeletionService->canDelete($id_e);
        if (! $canDelete) {
            $this->setLastError("L'entité ne peut pas être supprimée");
            $this->redirect("/Entite/detail?id_e=$id_e");
        }

        $entite_info = $this->getInstance(EntityInfoService::class)->getInfo($id_e);
        $entiteDeletionService->delete($id_e);

        $this->setLastMessage("L'entité « {$entite_info['denomination']} » a été supprimée");
        $this->redirect("/Entite/detail?id_e={$entite_info['entite_mere']}");
    }

    public function activerAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $id_e = $recuperateur->getInt('id_e', 0);
        $active = $recuperateur->getInt('active', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $this->getInstance(EntityUpdateService::class)->setActive($id_e, (bool)$active);
        $entite_info = $this->getInstance(EntityInfoService::class)->getInfo($id_e);
        if ($active) {
            $message = "L'entite «{$entite_info['denomination']}» est désormais " . ($entite_info['is_active'] ? 'active' : 'inactive');
            $this->setLastMessage($message);
        }

        $this->redirect("/Entite/detail?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function importAgentAction(): void
    {
        $recuperateur = new Recuperateur($_POST);

        $id_e = $recuperateur->getInt('id_e');

        $delete_all = $recuperateur->get('delete_all');

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $fileUploader = new FileUploader();
        $file_path = $fileUploader->getFilePath('csv_agent');
        if (!$file_path) {
            $this->setLastError('Impossible de lire le fichier : ' . $fileUploader->getLastError());
            $this->redirect('/Entite/import?onglet=agents');
        }

        $nb_agent = $this->getInstance(AgentImportService::class)->import($file_path, $id_e, (bool)$delete_all);

        $this->setLastMessage("$nb_agent agents ont été créés");
        $this->redirect("/Entite/import?onglet=agents&id_e=$id_e");
    }

    /**
     * @throws UnrecoverableException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doImportAction(): void
    {
        $recuperateur = $this->getPostInfo();

        $id_e = $recuperateur->getInt('id_e', 0);
        $centre_de_gestion = $recuperateur->getInt('centre_de_gestion');
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $fileUploader = new FileUploader();
        $file_path = $fileUploader->getFilePath('csv_col');
        if (!$file_path) {
            $this->setLastError('Impossible de lire le fichier');
            $this->redirect("/Entite/import?id_e=$id_e");
        }

        $CSV = new CSV();
        $colList = $CSV->get($file_path, ',');

        $nb_col = 0;
        foreach ($colList as $col) {
            if (!isset($col[0])) {
                throw new \RuntimeException('Le format du fichier csv est incorrect.');
            }
            $this->getInstance(EntityCreationService::class)->create(
                $col[0],
                $col[1] ?? '',
                EntityType::COLLECTIVITE->value,
                $id_e,
                $centre_de_gestion,
            );
            $nb_col++;
        }

        $this->setLastMessage(
            $nb_col > 1 ? "$nb_col collectivités ont été créées" : "$nb_col collectivité a été créée"
        );
        $this->redirect("/Entite/detail/?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function importGradeAction(): void
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $fileUploader = new FileUploader();
        $file_path = $fileUploader->getFilePath('csv_grade');

        if (!$file_path) {
            $this->setLastError("Impossible de lire le fichier : " . $fileUploader->getLastError());
            $this->redirect("/Entite/import?onglet=grades");
        }

        $CSV = new CSV();
        $gradeSQL = $this->getInstance(GradeSQL::class);
        $gradeSQL->clean();

        $fileContent = $CSV->get($file_path, ';');

        $nb_grade = 0;
        foreach ($fileContent as $info) {
            if (count($info) != 6) {
                continue;
            }
            $gradeSQL->add($info);
            $nb_grade++;
        }
        $this->setLastMessage("$nb_grade grades ont été importés");
        $this->redirect("/Entite/import?page=2");
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function exportConfigAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('template_milieu', 'EntiteExportConfig');
        $this->setNavigationInfo($id_e, 'Entite/exportConfig');
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_EXPORT_CONFIG);
        $this->setPageTitle('Export de la configuration');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function importConfigAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('template_milieu', 'EntiteImportConfig');
        $this->setNavigationInfo($id_e, 'Entite/importConfig');
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_IMPORT_CONFIG);
        $this->setPageTitle('Import de la configuration');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function exportConfigVerifAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);
        $options = [];
        foreach (ExportConfigService::getOptions() as $id => $label) {
            $options[$id] = $recuperateur->get($id);
        }
        $exportConfigService = $this->getObjectInstancier()->getInstance(ExportConfigService::class);
        $exportInfo = $exportConfigService->getInfo($id_e, $options);

        $generator = new UriSafeTokenGenerator();
        $password = $generator->generateToken();
        $this->getObjectInstancier()->getInstance(MemoryCache::class)->store(
            "export_configuration_password_$id_e",
            $password,
            60
        );

        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('password', $password);
        $this->setViewParameter('exportInfo', $exportInfo);
        $this->setViewParameter('template_milieu', 'EntiteExportConfigVerif');
        $this->setNavigationInfo($id_e, 'Entite/exportConfig');
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_EXPORT_CONFIG);
        $this->setViewParameter('options', $options);
        $this->setPageTitle("Vérification de l'export de la configuration");
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws JsonException
     */
    public function doExportConfigAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $options = [];
        $link = '/Entite/exportConfigVerif?';
        foreach (ExportConfigService::getOptions() as $id => $label) {
            $options[$id] = $recuperateur->get($id);
            $link .= sprintf('%s=%s&', $id, $options[$id]);
        }

        $password = $this->getObjectInstancier()
            ->getInstance(MemoryCache::class)
            ->fetch("export_configuration_password_$id_e");
        if (empty($password)) {
            $this->setLastError('Export impossible : Expiration du mot de passe généré');
            $this->redirect($link);
        }

        $exportConfigService = $this->getObjectInstancier()->getInstance(ExportConfigService::class);
        $exportInfo = $exportConfigService->getExportedFile($id_e, $options);
        $encryptedInfo = $this->getInstance(Crypto::class)
            ->encrypt($exportInfo, $password);

        $filename = 'export.json';

        $this->getObjectInstancier()->getInstance(SendFileToBrowser::class)
            ->sendData($encryptedInfo, $filename, 'application/json');
    }

    /**
     * @throws DonneesFormulaireException
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doImportConfigAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e', 0);
        $this->checkDroitFor($id_e, DroitService::DROIT_SYSTEM, DroitType::EDITION);
        $fileUploader = new FileUploader();
        $file_content = $fileUploader->getFileContent('pser');
        $password = $this->getPostInfo()->get('password');
        $message = $this->getInstance(Crypto::class)->decrypt($file_content, $password);

        $message = json_decode($message, true, 512, JSON_THROW_ON_ERROR);
        $importConfigService = $this->getObjectInstancier()->getInstance(ImportConfigService::class);
        $importConfigService->import($message, $id_e);
        $lastErrors = $importConfigService->getLastErrors();
        $this->setLastMessage('Les données ont été importées<br/>' . implode('<br/>', $lastErrors));
        $this->redirect("/Entite/detail?id_e=$id_e");
    }
}
