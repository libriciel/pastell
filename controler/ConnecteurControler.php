<?php

use ParagonIE\Halite\Alerts\CannotPerformOperation;
use ParagonIE\Halite\Alerts\InvalidDigestLength;
use ParagonIE\Halite\Alerts\InvalidKey;
use ParagonIE\Halite\Alerts\InvalidMessage;
use ParagonIE\Halite\Alerts\InvalidSalt;
use ParagonIE\Halite\Alerts\InvalidType;
use Pastell\Service\Connecteur\ConnecteurActionService;
use Pastell\Service\Connecteur\ConnecteurCreationService;
use Pastell\Service\Connecteur\ConnecteurDefinitionService;
use Pastell\Service\Connecteur\ConnecteurDeletionService;
use Pastell\Service\Connecteur\ConnecteurExportService;
use Pastell\Service\Connecteur\ConnecteurFileService;
use Pastell\Service\Connecteur\ConnecteurImportService;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Connecteur\ConnecteurModificationService;
use Pastell\Service\Connecteur\Frequence\ConnecteurFrequenceService;
use Pastell\Service\Daemon\JobConsultationService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Menu\MenuGaucheService;
use Pastell\ViewModel\DeleteConfirmation;

class ConnecteurControler extends PastellControler
{
    /**
     * @deprecated 4.1.27 Use ConnecteurDefinitionService instead
     */
    protected function getConnecteurDefinitionFile(): ConnecteurDefinitionFiles
    {
        return $this->getInstance(ConnecteurDefinitionFiles::class);
    }

    private function getConnecteurActionService(): ConnecteurActionService
    {
        return $this->getInstance(ConnecteurActionService::class);
    }

    private function getConnecteurModificationService(): ConnecteurModificationService
    {
        return $this->getInstance(ConnecteurModificationService::class);
    }

    private function getConnecteurDefinitionService(): ConnecteurDefinitionService
    {
        return $this->getInstance(ConnecteurDefinitionService::class);
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function _beforeAction(): void
    {
        parent::_beforeAction();

        $id_e = $this->getGetInfo()->getInt('id_e', 0);
        $global = $this->getGetInfo()->getInt('global', 0);
        if (! $id_e || ! $global) {
            $id_ce = $this->getGetInfo()->getInt('id_ce');
            $connecteur_entite_info = $this->getInstance(ConnecteurInfoService::class)->getInfo($id_ce);
            if (! $id_e) {
                $id_e = $connecteur_entite_info['id_e'] ?? 0;
            }
            if (! $global) {
                $global = $connecteur_entite_info['global'] ?? 0;
            }
        }
        $this->setViewParameter('id_e', $id_e);
        $this->setNavigationInfo($id_e, "Entite/connecteur?global=$global");
        $this->setMenuGaucheSelect($global ? MenuGaucheService::ENTITE_CONNECTEUR_GLOBAL : MenuGaucheService::ENTITE_CONNECTEUR_LOCAL);
        $this->setViewParameter('id_e_menu', $id_e);
        $this->setViewParameter('type_e_menu', '');
        $this->setEntiteMenuGauche($id_e);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_CONNECTEUR, DroitType::ACTION);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @deprecated 4.1.21 Use checkDroitFor() instead
     */
    public function hasDroitEdition($id_e): void
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function getConnectorEntityDetails(int $entityId): array
    {
        $details = $this->getInstance(ConnecteurInfoService::class)->getInfo($entityId);
        if (!$details) {
            $this->setLastError("Ce connecteur n'existe pas");
            $this->redirect('/Entite/detail?page=3');
        }
        return $details;
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    private function getConnecteurIdE(int $id_ce): int
    {
        return (int)$this->getConnectorEntityDetails($id_ce)['id_e'];
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    private function checkConnecteurDroit(int $id_ce, DroitType $droit_type): int
    {
        $id_e = $this->getConnecteurIdE($id_ce);
        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, $droit_type);
        return $id_e;
    }

    /**
     * @deprecated Utiliser checkDroitFor(getConnecteurIdE($id_ce), ...) directement
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function verifDroitOnConnecteur($id_ce)
    {
        $connecteur_entite_info = $this->getConnectorEntityDetails($id_ce);
        $this->checkDroitFor($connecteur_entite_info['id_e'], DroitService::DROIT_CONNECTEUR, DroitType::EDITION);
        return $connecteur_entite_info;
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws Exception
     */
    public function recupFileAction(): void
    {
        $id_ce = $this->getGetInfo()->getInt('id_ce');
        $field = (string)$this->getGetInfo()->get('field');
        $num = $this->getGetInfo()->getInt('num');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $connecteurFileService = $this->getInstance(ConnecteurFileService::class);
        try {
            $file_path = $connecteurFileService->getFilePath($id_ce, $field, $num);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Connecteur/edition?id_ce=$id_ce");
        }

        $this->getInstance(SendFileToBrowser::class)->send(
            $file_path,
            $connecteurFileService->getFileName($id_ce, $field, $num)
        );
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws Exception
     */
    public function deleteFileAction(): void
    {
        $csrf_token = $this->getPostInfo()->get('csrf_token');
        $id_ce = $this->getGetInfo()->getInt('id_ce');
        $field = (string)$this->getGetInfo()->get('field');
        $num = $this->getGetInfo()->getInt('num');

        $this->getInstance(CSRFToken::class)->verifParamToken($csrf_token);
        $id_e = $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $this->getConnecteurModificationService()->removeFile(
            $id_ce,
            $field,
            $num,
            $id_e,
            $this->getId_u(),
            "Le fichier $field a été supprimé"
        );

        $this->redirect("/Connecteur/editionModif?id_ce=$id_ce");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function deleteAction(): void
    {
        $id_ce = $this->getGetInfo()->getInt('id_ce');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);
        $connector_info = $this->getConnectorEntityDetails($id_ce);

        $this->renderDeleteConfirmation(
            "Suppression du connecteur {$connector_info['libelle']}",
            new DeleteConfirmation(
                'Connecteur/doDelete',
                "Connecteur/edition?id_ce=$id_ce",
                [$connector_info],
                ['Type' => 'type', 'Identifiant' => 'id_connecteur', 'Libellé' => 'libelle'],
                ['id_ce' => $id_ce],
            )
        );
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doDeleteAction(): void
    {
        $id_ce = $this->getPostInfo()->getInt('id_ce');

        $id_e = $this->checkConnecteurDroit($id_ce, DroitType::EDITION);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $connecteur_info = $this->getConnectorEntityDetails($id_ce);

        try {
            $this->getInstance(ConnecteurDeletionService::class)->deleteConnecteur($id_ce);
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Connecteur/edition?id_ce=$id_ce");
        }

        $this->setLastMessage("Le connecteur « {$connecteur_info['libelle']} » a été supprimé.");
        $this->redirect("/Entite/connecteur?global={$connecteur_info['global']}&id_e={$connecteur_info['id_e']}");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws Exception
     */
    private function setConnecteurInfo(int $id_ce): void
    {
        $connecteur_entite_info = $this->getConnectorEntityDetails($id_ce);
        $id_e = (int)$connecteur_entite_info['id_e'];
        $connecteurDefinitionService = $this->getConnecteurDefinitionService();
        $has_definition = $connecteurDefinitionService->exists(
            $connecteur_entite_info['id_connecteur'],
            (bool)$connecteur_entite_info['global']
        );

        if ($has_definition) {
            $donneesFormulaire = $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire($id_ce);
            $action = $connecteurDefinitionService->getDocumentType($connecteur_entite_info)->getAction();
        } else {
            $donneesFormulaire = $this->getDonneesFormulaireFactory()->getNonPersistingDonneesFormulaire();
            $action = [];
        }

        $this->setViewParameter('has_definition', $has_definition);
        $this->setViewParameter('donneesFormulaire', $donneesFormulaire);
        $this->setViewParameter('action', $action);
        $this->setViewParameter('inject', ['id_e' => $id_e, 'id_ce' => $id_ce, 'id_d' => '', 'action' => '']);
        $this->setViewParameter('my_role', '');
        $this->setViewParameter(
            'entite_denomination',
            $this->getInstance(EntityInfoService::class)->getDenomination($id_e)
        );
        $this->setViewParameter('connecteur_entite_info', $connecteur_entite_info);
        $this->setViewParameter('id_ce', $id_ce);
        $this->setViewParameter('id_e', $id_e);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function editionModifAction(): void
    {
        $id_ce = $this->getGetInfo()->getInt('id_ce');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $this->setConnecteurInfo($id_ce);
        $this->setViewParameter('action_url', 'Connecteur/doEditionModif');
        $this->setViewParameter('recuperation_fichier_url', "Connecteur/recupFile?id_ce=$id_ce");
        $this->setViewParameter('suppression_fichier_url', "Connecteur/deleteFile?id_ce=$id_ce");
        $this->setViewParameter('page', 0);
        $this->setViewParameter('externalDataURL', 'Connecteur/externalData');

        $this->setViewParameter(
            'page_title',
            sprintf(
                'Configuration du connecteur « %s » pour « %s »',
                $this->getViewParameterByKey('connecteur_entite_info')['libelle'],
                $this->getViewParameterByKey('entite_denomination')
            )
        );
        $this->setViewParameter('template_milieu', 'ConnecteurEditionModif');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws Exception
     */
    public function doEditionModifAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_ce = $recuperateur->getInt('id_ce');
        $external_data_button = $recuperateur->get('external_data_button');
        $add_file = $recuperateur->get('ajouter') === 'ajouter';
        $field_submitted = $recuperateur->get('fieldSubmittedId');

        $id_e = $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $connecteurModificationService = $this->getConnecteurModificationService();
        $result = $connecteurModificationService->editConnecteurFormulaire(
            $id_ce,
            $recuperateur,
            new FileUploader(),
            false,
            $id_e,
            $this->getId_u(),
            'Modification du connecteur'
        );
        if (! $result) {
            $this->setLastError($connecteurModificationService->getLastMessage());
        }

        if ($external_data_button) {
            $this->redirect(urldecode($external_data_button));
        }
        if (! $add_file) {
            $this->redirect("/Connecteur/edition?id_ce=$id_ce");
        }
        $this->getConnecteurActionService()->add(
            $id_e,
            $this->getId_u(),
            $id_ce,
            '',
            ConnecteurActionService::ACTION_MODIFFIE,
            "Le fichier $field_submitted a été modifié"
        );
        $this->redirect("/Connecteur/editionModif?id_ce=$id_ce");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws Exception
     */
    public function editionAction(): void
    {
        $id_ce = $this->getGetInfo()->getInt('id_ce');

        $this->checkConnecteurDroit($id_ce, DroitType::LECTURE);

        $this->setConnecteurInfo($id_ce);
        $connecteur_entite_info = $this->getViewParameterByKey('connecteur_entite_info');
        $connecteurFrequenceService = $this->getInstance(ConnecteurFrequenceService::class);
        $connecteurFrequenceData = $connecteurFrequenceService->getForConnecteur($connecteur_entite_info);
        $connecteurFrequenceDataByFlux = $connecteurFrequenceService->getForConnecteurByFlux($connecteur_entite_info);
        $action_possible = $this->getViewParameterByKey('has_definition')
            ? $this->getActionPossible()->getActionPossibleOnConnecteur($id_ce, $this->getId_u())
            : [];

        $this->setViewParameter('recuperation_fichier_url', "Connecteur/recupFile?id_ce=$id_ce");
        $this->setViewParameter(
            'fieldDataList',
            $this->getViewParameterByKey('donneesFormulaire')->getFieldDataListAllOnglet('')
        );
        $this->setViewParameter('job_list', $this->getInstance(JobConsultationService::class)->getJobsForConnecteur($id_ce));
        $this->setViewParameter('return_url', urlencode("Connecteur/edition?id_ce=$id_ce"));
        $this->setViewParameter('connecteurFrequenceData', $connecteurFrequenceData);
        $this->setViewParameter(
            'connecteur_frequence_expression',
            $connecteurFrequenceService->getExpressionLabel($connecteurFrequenceData)
        );
        $this->setViewParameter('connecteurFrequenceDataByFlux', $connecteurFrequenceDataByFlux);
        $this->setViewParameter(
            'connecteur_frequence_expression_by_flux',
            array_map($connecteurFrequenceService->getExpressionLabel(...), $connecteurFrequenceDataByFlux)
        );
        $this->setViewParameter('connecteur_hash', $this->getConnecteurActionService()->getLastHash($id_ce));
        $this->setViewParameter('usage_flux_list', $this->getInstance(ConnecteurInfoService::class)->getFluxUsage($id_ce));
        $this->setViewParameter('action_possible', $action_possible);

        $this->setViewParameter(
            'page_title',
            "Configuration des connecteurs pour « {$this->getViewParameterByKey('entite_denomination')} »"
        );
        $this->setViewParameter('template_milieu', 'ConnecteurEdition');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function etatAction(): void
    {
        $id_ce = $this->getGetInfo()->getInt('id_ce');
        $offset = $this->getPostOrGetInfo()->getInt('offset', 0);
        $limit = 20;

        $id_e = $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $connecteur_entite_info = $this->getConnectorEntityDetails($id_ce);
        $entite_denomination = $this->getInstance(EntityInfoService::class)->getDenomination($id_e);
        $connecteurActionService = $this->getConnecteurActionService();

        $this->setViewParameter('id_ce', $id_ce);
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('limit', $limit);
        $this->setViewParameter('count', $connecteurActionService->countByIdCe($id_ce));
        $this->setViewParameter('connecteurAction', $connecteurActionService->getByIdCe($id_ce, $offset, $limit));

        $this->setViewParameter(
            'page_title',
            "États du connecteur « {$connecteur_entite_info['libelle']} » pour « $entite_denomination »"
        );
        $this->setViewParameter('template_milieu', 'ConnecteurEtat');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function newAction(): void
    {
        $id_e = $this->getGetInfo()->getInt('id_e');
        $global = $this->getGetInfo()->getInt('global', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);

        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('global', $global);
        $this->setViewParameter(
            'all_connecteur_dispo',
            $this->getConnecteurDefinitionService()->getAll((bool)$global)
        );

        $this->setViewParameter('page_title', "Ajout d'un connecteur");
        $this->setViewParameter('template_milieu', 'ConnecteurNew');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doNewAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $global = $recuperateur->getInt('global', 0);
        $id_connecteur = (string)$recuperateur->get('id_connecteur');
        $libelle = (string)$recuperateur->get('libelle');

        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);

        try {
            $this->getInstance(ConnecteurCreationService::class)->createConnecteur(
                $id_connecteur,
                $this->getConnecteurDefinitionService()->getType($id_connecteur, (bool)$global),
                $global,
                $id_e,
                $this->getId_u(),
                $libelle,
                [],
                "Le connecteur $id_connecteur « $libelle » a été créé"
            );
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Connecteur/new?global=$global&id_e=$id_e");
        }

        $this->setLastMessage('Connecteur ajouté avec succès');
        $this->redirect("/Entite/connecteur?global=$global&id_e=$id_e");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function editionLibelleAction(): void
    {
        $id_ce = $this->getGetInfo()->getInt('id_ce');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $connecteur_entite_info = $this->getConnectorEntityDetails($id_ce);

        $this->setViewParameter('connecteur_entite_info', $connecteur_entite_info);
        $this->setViewParameter('page_title', "Modification du connecteur  « {$connecteur_entite_info['libelle']} »");
        $this->setViewParameter('template_milieu', 'ConnecteurEditionLibelle');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doEditionLibelleAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_ce = $recuperateur->getInt('id_ce');
        $libelle = (string)$recuperateur->get('libelle');

        $id_e = $this->checkConnecteurDroit($id_ce, DroitType::EDITION);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);

        if ($libelle === '') {
            $this->setLastError('Le libellé est obligatoire.');
            $this->redirect("/Connecteur/editionLibelle?id_ce=$id_ce");
        }

        try {
            $this->getConnecteurModificationService()->editConnecteurLibelle(
                $id_ce,
                $libelle,
                id_e: $id_e,
                id_u: $this->getId_u(),
                message: "Le libellé a été modifié en « $libelle »"
            );
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Connecteur/editionLibelle?id_ce=$id_ce");
        }

        $this->setLastMessage("Le connecteur « $libelle » a été modifié.");
        $this->redirect("/Connecteur/edition?id_ce=$id_ce");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws Exception
     */
    public function exportAction(): void
    {
        $id_ce = $this->getGetInfo()->getInt('id_ce');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $password = $this->getInstance(ConnecteurExportService::class)->generatePassword($id_ce);

        $this->setViewParameter('id_ce', $id_ce);
        $this->setViewParameter('password', $password);

        $this->setViewParameter('page_title', 'Connecteur - Export');
        $this->setViewParameter('template_milieu', 'ConnecteurExport');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws CannotPerformOperation
     * @throws InvalidDigestLength
     * @throws InvalidKey
     * @throws InvalidMessage
     * @throws InvalidSalt
     * @throws InvalidType
     * @throws Exception
     */
    public function doExportAction(): void
    {
        $id_ce = $this->getPostInfo()->getInt('id_ce');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $connecteurExportService = $this->getInstance(ConnecteurExportService::class);
        try {
            $encrypted_export = $connecteurExportService->getEncryptedExport($id_ce);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Connecteur/edition?id_ce=$id_ce");
        }

        $this->getInstance(SendFileToBrowser::class)->sendData(
            $encrypted_export,
            $connecteurExportService->getExportFileName($id_ce),
            'application/json'
        );
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function importAction(): void
    {
        $id_ce = $this->getGetInfo()->getInt('id_ce');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        $connecteur_entite_info = $this->getConnectorEntityDetails($id_ce);

        $this->setViewParameter('connecteur_entite_info', $connecteur_entite_info);
        $this->setViewParameter(
            'page_title',
            "Importer des données pour le connecteur « {$connecteur_entite_info['libelle']} »"
        );
        $this->setViewParameter('template_milieu', 'ConnecteurImport');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doImportAction(): void
    {
        $id_ce = $this->getPostInfo()->getInt('id_ce');
        $password = (string)$this->getPostInfo()->get('password');
        $file_content = (string)(new FileUploader())->getFileContent('pser');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        try {
            $this->getInstance(ConnecteurImportService::class)->import($id_ce, $file_content, $password, $this->getId_u());
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Connecteur/import?id_ce=$id_ce");
        }

        $this->setLastMessage(ConnecteurImportService::IMPORT_MESSAGE);
        $this->redirect("/Connecteur/edition?id_ce=$id_ce");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws Exception
     */
    public function actionAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $action = (string)$recuperateur->get('action');
        $id_ce = $recuperateur->getInt('id_ce', 0);

        $this->checkConnecteurDroit($id_ce, DroitType::ACTION);

        $actionPossible = $this->getActionPossible();
        if (! $actionPossible->isActionPossibleOnConnecteur($id_ce, $this->getId_u(), $action)) {
            $this->setLastError("L'action « $action »  n'est pas permise : " . $actionPossible->getLastBadRule());
            $this->redirect("/Connecteur/edition?id_ce=$id_ce");
        }

        $actionExecutorFactory = $this->getActionExecutorFactory();
        $result = $actionExecutorFactory->executeOnConnecteur($id_ce, $this->getId_u(), $action);
        if ($result) {
            $this->setLastMessage($actionExecutorFactory->getLastMessage());
        } else {
            $this->setLastError($actionExecutorFactory->getLastMessage());
        }
        $this->redirect("/Connecteur/edition?id_ce=$id_ce");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws Exception
     */
    public function externalDataAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_ce = $recuperateur->getInt('id_ce');
        $field = (string)$recuperateur->get('field');

        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        try {
            $action_name = $this->getConnecteurDefinitionService()
                ->getChoiceActionName($this->getConnectorEntityDetails($id_ce), $field);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Connecteur/editionModif?id_ce=$id_ce");
        }

        $actionExecutorFactory = $this->getActionExecutorFactory();
        if (! $actionExecutorFactory->displayChoiceOnConnecteur($id_ce, $this->getId_u(), $action_name, $field)) {
            $this->setLastError($actionExecutorFactory->getLastMessage());
            $this->redirect("/Connecteur/editionModif?id_ce=$id_ce");
        }
    }

    /**
     * @throws UnrecoverableException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function addExternalData(int $id_ce, string $field, bool $from_api = false): bool
    {
        $this->checkConnecteurDroit($id_ce, DroitType::EDITION);

        return $this->getConnecteurModificationService()->addExternalData(
            $id_ce,
            $field,
            $this->getId_u(),
            "L'external data $field a été modifié",
            $from_api
        );
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws UnrecoverableException
     */
    public function doExternalDataAction(): void
    {
        $recuperateur = $this->getPostOrGetInfo();
        $id_ce = $recuperateur->getInt('id_ce');
        $field = (string)$recuperateur->get('field');

        if (! $this->addExternalData($id_ce, $field)) {
            $this->setLastError($this->getConnecteurModificationService()->getLastMessage());
        }
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws UnrecoverableException
     */
    public function doExternalDataApiAction(): void
    {
        $recuperateur = $this->getPostOrGetInfo();
        $id_ce = $recuperateur->getInt('id_ce');
        $field = (string)$recuperateur->get('field');

        $this->addExternalData($id_ce, $field, true);
    }
}
