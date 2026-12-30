<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

use ConnecteurEntiteSQL;
use DonneesFormulaireFactory;
use Exception;
use FluxEntiteSQL;
use UnrecoverableException;

final class ConnecteurInfoService
{
    public function __construct(
        private readonly ConnecteurEntiteSQL $connecteurEntiteSQL,
        private readonly FluxEntiteSQL $fluxEntiteSQL,
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
    ) {
    }

    public function getInfo(int $id_ce): ?array
    {
        return $this->connecteurEntiteSQL->getInfo($id_ce) ?: null;
    }

    /**
     * @throws UnrecoverableException
     */
    public function getInfoForEntity(int $id_e, int $id_ce): array
    {
        $connecteur_info = $this->getInfo($id_ce);
        if ($connecteur_info === null) {
            throw new UnrecoverableException("Ce connecteur n'existe pas.");
        }
        if ((int)$connecteur_info['id_e'] !== $id_e) {
            throw new UnrecoverableException("Le connecteur $id_ce n'appartient pas à l'entité $id_e");
        }
        return $connecteur_info;
    }

    /**
     * @throws Exception
     */
    public function getDataWithoutPassword(int $id_ce): array
    {
        return $this->donneesFormulaireFactory->getConnecteurEntiteFormulaire($id_ce)->getRawDataWithoutPassword();
    }

    public function getAll(): array
    {
        return $this->connecteurEntiteSQL->getAllForPlateform();
    }

    public function getAllByEntity(int $id_e): array
    {
        return $this->connecteurEntiteSQL->getAll($id_e);
    }

    public function getGlobalByEntity(int $id_e): array
    {
        return $this->connecteurEntiteSQL->getAllGlobalByIde($id_e);
    }

    public function getLocalByEntity(int $id_e): array
    {
        return $this->connecteurEntiteSQL->getAllLocalByIde($id_e);
    }

    public function getAllByConnecteurId(string $id_connecteur): array
    {
        return $this->connecteurEntiteSQL->getAllById($id_connecteur);
    }

    public function getFluxUsage(int $id_ce): array
    {
        return $this->fluxEntiteSQL->getFluxAndEntityByConnectorId((string)$id_ce);
    }
}
