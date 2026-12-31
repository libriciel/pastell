<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

use ConnecteurEntiteSQL;
use DonneesFormulaireException;
use DonneesFormulaireFactory;
use Exception;
use ParagonIE\Halite\Alerts\CannotPerformOperation;
use ParagonIE\Halite\Alerts\InvalidDigestLength;
use ParagonIE\Halite\Alerts\InvalidKey;
use ParagonIE\Halite\Alerts\InvalidSalt;
use ParagonIE\Halite\Alerts\InvalidSignature;
use ParagonIE\Halite\Alerts\InvalidType;
use Pastell\Service\Crypto;
use UnrecoverableException;

final class ConnecteurImportService
{
    public const IMPORT_MESSAGE = 'Les données du connecteur ont été importées';

    public function __construct(
        private readonly ConnecteurEntiteSQL $connecteurEntiteSQL,
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly ConnecteurActionService $connecteurActionService,
        private readonly Crypto $crypto,
    ) {
    }

    /**
     * @throws CannotPerformOperation
     * @throws InvalidDigestLength
     * @throws InvalidKey
     * @throws InvalidSalt
     * @throws InvalidSignature
     * @throws InvalidType
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function import(int $id_ce, string $file_content, string $password, int $id_u): void
    {
        $donneesFormulaire = $this->donneesFormulaireFactory->getConnecteurEntiteFormulaire($id_ce);
        try {
            $donneesFormulaire->jsonImport($file_content);
        } catch (DonneesFormulaireException) {
            $donneesFormulaire->jsonImport($this->crypto->decrypt($file_content, $password));
        }

        $this->connecteurActionService->add(
            (int)$this->connecteurEntiteSQL->getInfo($id_ce)['id_e'],
            $id_u,
            $id_ce,
            '',
            ConnecteurActionService::ACTION_MODIFFIE,
            self::IMPORT_MESSAGE
        );
    }
}
