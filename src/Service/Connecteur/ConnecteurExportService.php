<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

use ConnecteurEntiteSQL;
use DonneesFormulaireFactory;
use Exception;
use MemoryCache;
use ParagonIE\Halite\Alerts\CannotPerformOperation;
use ParagonIE\Halite\Alerts\InvalidDigestLength;
use ParagonIE\Halite\Alerts\InvalidKey;
use ParagonIE\Halite\Alerts\InvalidMessage;
use ParagonIE\Halite\Alerts\InvalidSalt;
use ParagonIE\Halite\Alerts\InvalidType;
use Pastell\Service\Crypto;
use Pastell\Service\TokenGenerator;
use UnrecoverableException;

final class ConnecteurExportService
{
    private const PASSWORD_CACHE_KEY = 'export_connector_password_%d';
    private const PASSWORD_CACHE_TTL = 60;

    public function __construct(
        private readonly ConnecteurEntiteSQL $connecteurEntiteSQL,
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly MemoryCache $memoryCache,
        private readonly TokenGenerator $tokenGenerator,
        private readonly Crypto $crypto,
    ) {
    }

    /**
     * @throws Exception
     */
    public function generatePassword(int $id_ce): string
    {
        $password = $this->tokenGenerator->generate();
        $this->memoryCache->store($this->getPasswordCacheKey($id_ce), $password, self::PASSWORD_CACHE_TTL);
        return $password;
    }

    /**
     * @throws UnrecoverableException
     * @throws CannotPerformOperation
     * @throws InvalidDigestLength
     * @throws InvalidKey
     * @throws InvalidMessage
     * @throws InvalidSalt
     * @throws InvalidType
     * @throws Exception
     */
    public function getEncryptedExport(int $id_ce): string
    {
        $password = $this->memoryCache->fetch($this->getPasswordCacheKey($id_ce));
        if (empty($password)) {
            throw new UnrecoverableException('Export impossible : Expiration du mot de passe généré');
        }
        try {
            $donneesFormulaire = $this->donneesFormulaireFactory->getConnecteurEntiteFormulaire($id_ce);
        } catch (Exception) {
            throw new UnrecoverableException(
                'Export impossible : Impossible de trouver la définition de ce connecteur'
            );
        }
        return $this->crypto->encrypt($donneesFormulaire->jsonExport(), $password);
    }

    public function getExportFileName(int $id_ce): string
    {
        $connecteur_info = $this->connecteurEntiteSQL->getInfo($id_ce);
        return str_replace(' ', '_', $connecteur_info['libelle']) . '.json';
    }

    private function getPasswordCacheKey(int $id_ce): string
    {
        return sprintf(self::PASSWORD_CACHE_KEY, $id_ce);
    }
}
