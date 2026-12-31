<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

use DonneesFormulaireFactory;
use Exception;
use UnrecoverableException;

final class ConnecteurFileService
{
    public function __construct(
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
    ) {
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function getFilePath(int $id_ce, string $field_name, int $file_number): string
    {
        $file_path = $this->donneesFormulaireFactory
            ->getConnecteurEntiteFormulaire($id_ce)
            ->getFilePath($field_name, $file_number);
        if (!is_file($file_path)) {
            throw new UnrecoverableException("Ce fichier n'existe pas");
        }
        return $file_path;
    }

    /**
     * @throws Exception
     */
    public function getFileName(int $id_ce, string $field_name, int $file_number): string
    {
        return (string)$this->donneesFormulaireFactory
            ->getConnecteurEntiteFormulaire($id_ce)
            ->getFileName($field_name, $file_number);
    }
}
