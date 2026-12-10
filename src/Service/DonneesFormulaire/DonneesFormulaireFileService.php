<?php

declare(strict_types=1);

namespace Pastell\Service\DonneesFormulaire;

use ActionExecutorFactory;
use Closure;
use DonneesFormulaire;
use DonneesFormulaireException;
use DonneesFormulaireFactory;
use Exception;
use SendFileToBrowser;
use TmpFolder;
use UnrecoverableException;
use ZipArchive;

final class DonneesFormulaireFileService
{
    public function __construct(
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly ActionExecutorFactory $actionExecutorFactory,
        private readonly TmpFolder $tmpFolder,
        private readonly SendFileToBrowser $sendFileToBrowser,
    ) {
    }

    /**
     * @return OnChangeActionResult[]
     * @throws DonneesFormulaireException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function addFileToDocument(
        int $id_e,
        int $id_u,
        string $id_d,
        string $field,
        string $file_name,
        string $file_path,
    ): array {
        return $this->addFile(
            $this->donneesFormulaireFactory->get($id_d),
            $field,
            $file_name,
            $file_path,
            fn(string $action_name) => $this->actionExecutorFactory->executeOnDocument(
                $id_e,
                $id_u,
                $id_d,
                $action_name
            ),
        );
    }

    /**
     * @return OnChangeActionResult[]
     * @throws DonneesFormulaireException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function addFileToConnecteur(
        int $id_u,
        int $id_ce,
        string $field,
        string $file_name,
        string $file_path,
    ): array {
        return $this->addFile(
            $this->donneesFormulaireFactory->getConnecteurEntiteFormulaire($id_ce),
            $field,
            $file_name,
            $file_path,
            fn(string $action_name) => $this->actionExecutorFactory->executeOnConnecteur(
                $id_ce,
                $id_u,
                $action_name
            ),
        );
    }

    /**
     * @throws Exception
     */
    public function sendArchive(
        DonneesFormulaire $donneesFormulaire,
        int $id_e,
        string $id_d_or_ce,
        string $field,
    ): void {
        $tmp_folder = $this->tmpFolder->create();
        try {
            $archive_path = \sprintf('%s/fichier-%s-%s-%s.zip', $tmp_folder, $id_e, $id_d_or_ce, $field);
            $this->createArchive($donneesFormulaire, $field, $archive_path);
            $this->sendFileToBrowser->send($archive_path);
        } finally {
            $this->tmpFolder->delete($tmp_folder);
        }
    }

    /**
     * @throws Exception
     */
    public function createArchive(DonneesFormulaire $donneesFormulaire, string $field, string $archive_path): void
    {
        $zipArchive = new ZipArchive();
        if ($zipArchive->open($archive_path, ZipArchive::CREATE) !== true) {
            throw new Exception("Impossible de créer le fichier d'archive $archive_path");
        }

        $file_name_list = [];
        foreach (array_keys($donneesFormulaire->get($field) ?: []) as $num) {
            $file_path = $donneesFormulaire->getFilePath($field, $num);
            $file_name = $this->getUniqueFileName($donneesFormulaire->getFileName($field, $num), $file_name_list);
            $file_name_list[] = $file_name;
            if (!$zipArchive->addFile($file_path, $file_name)) {
                throw new Exception(
                    "Impossible d'ajouter le fichier $file_path ($file_name) dans l'archive $archive_path"
                );
            }
        }
        $zipArchive->close();
    }

    /**
     * @param Closure(string): ?bool $executeAction
     * @return OnChangeActionResult[]
     * @throws DonneesFormulaireException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function addFile(
        DonneesFormulaire $donneesFormulaire,
        string $field,
        string $file_name,
        string $file_path,
        Closure $executeAction,
    ): array {
        $formField = $donneesFormulaire->getFormulaire()->getField($field);
        if ($formField === false) {
            throw new UnrecoverableException("Champ `$field` inexistant");
        }
        if (!$formField->isFile()) {
            throw new UnrecoverableException("Le champ `$field` n'est pas un champ fichier");
        }
        $file_num = 0;
        if ($formField->isMultiple()) {
            $file_num = count($donneesFormulaire->get($field) ?: []);
        }
        $donneesFormulaire->addFileFromCopy($field, $file_name, $file_path, $file_num);

        $result_list = [];
        foreach ($donneesFormulaire->getOnChangeAction() as $action_name) {
            $result_list[] = new OnChangeActionResult(
                (bool) $executeAction($action_name),
                (string) $this->actionExecutorFactory->getLastMessage()
            );
        }
        return $result_list;
    }

    private function getUniqueFileName(string $file_name, array $file_name_list): string
    {
        $path_parts = pathinfo($file_name);
        $extension = isset($path_parts['extension']) ? '.' . $path_parts['extension'] : '';
        $unique_file_name = $file_name;
        for ($duplicate_num = 2; \in_array($unique_file_name, $file_name_list, true); $duplicate_num++) {
            $unique_file_name = $path_parts['filename'] . '_' . $duplicate_num . $extension;
        }
        return $unique_file_name;
    }
}
