<?php

use Pastell\Service\Document\DocumentFieldEditabilityService;

class ModificationAction extends ActionExecutor
{
    public const ACTION_ID = 'modification';
    public const ACTION_MESSAGE = 'Modification du document';

    /**
     * @return bool
     * @throws DonneesFormulaireException
     * @throws ForbiddenException
     * @throws NotFoundException|JsonException
     */
    public function go(): bool
    {

        /** @var FileUploader $fileUploader */
        $fileUploader = $this->action_params['fileUploader'] ?? false;

        /** @var Recuperateur $recuperateur */
        $recuperateur = $this->action_params['recuperateur'] ?? false;
        $delete_file = $this->action_params['delete_file'] ?? false;
        $add_file = $this->action_params['add_file'] ?? false;

        if ($delete_file) {
            $field_name = $recuperateur->get('field');
            $field_num = $recuperateur->getInt('num', 0);
            $this->verifFieldIsEditable($this->id_e, $this->id_d, $field_name);
            $this->getDonneesFormulaire()->removeFile($field_name, $field_num);
        } elseif ($add_file) {
            $field_name = $recuperateur->get('field_name');
            $field_num = $recuperateur->getInt('field_num', 0);
            $file_name = $recuperateur->get('file_name');
            $file_path = $recuperateur->get('file_path');
            $this->verifFieldIsEditable($this->id_e, $this->id_d, $field_name);
            $this->getDonneesFormulaire()->addFileFromCopy($field_name, $file_name, $file_path, $field_num);
        } else {
            if (! $this->from_api) {
                $page = $recuperateur->getInt('page');
                $this->getDonneesFormulaire()->saveTab($recuperateur, $fileUploader, $page);
            } else {
                $this->getDonneesFormulaire()->setTabDataVerif($recuperateur->getAll());
                $this->getDonneesFormulaire()->saveAllFile($fileUploader);
            }
        }
        //Mise à jour du titre
        $titre = $this->getDonneesFormulaire()->getTitre();
        $this->getDocument()->setTitre($this->id_d, $titre);

        if ($this->getDonneesFormulaire()->isModified()) {
            $action_name = $this->getDocumentActionEntiteSQL()->getLastAction($this->id_e, $this->id_d) ?? '';
            if ($this->needChangeEtatToModification($action_name)) {
                $this->changeOrUpdateAction(self::ACTION_ID, self::ACTION_MESSAGE, true);
            } else {
                $this->getJournalEntryService()->addSQL(
                    JournalEventType::DOCUMENT_ACTION,
                    $this->id_e,
                    $this->id_u,
                    $this->id_d,
                    $action_name,
                    self::ACTION_MESSAGE
                );
            }
        }

        //Traitement du ONCHANGE
        $message = '';
        $result = true;

        foreach ($this->getDonneesFormulaire()->getOnChangeAction() as $action_on_change) {
            $actionExecutorFactory = $this->objectInstancier->getInstance(ActionExecutorFactory::class);
            $result = $result && $actionExecutorFactory->executeOnDocumentCritical(
                $this->id_e,
                $this->id_u,
                $this->id_d,
                $action_on_change,
                $this->id_destinataire,
                $this->from_api,
                $this->action_params,
                $this->id_worker,
                false,
            );
            $last_message = $actionExecutorFactory->getLastMessage();
            if ($last_message) {
                $message .= "$last_message\n";
            }
        }
        if ($message) {
            $this->setLastMessage($message);
        }

        return $result;
    }

    public function needChangeEtatToModification(string $action_name): bool
    {
        $actionObject = $this->getDocumentType()->getAction();
        $modification_no_change_etat = $actionObject->getProperties($action_name, Action::MODIFICATION_NO_CHANGE_ETAT);
        return !$modification_no_change_etat;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function verifFieldIsEditable($id_e, $id_d, $field_name): void
    {
        $this->objectInstancier->getInstance(DocumentFieldEditabilityService::class)
            ->checkFieldIsEditable((int) $id_e, (string) $id_d, (string) $field_name);
    }

    public function updateJobQueueAfterExecution(): bool
    {
        return false;
    }
}
