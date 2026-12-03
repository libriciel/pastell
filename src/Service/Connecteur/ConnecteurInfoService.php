<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

use ConnecteurEntiteSQL;
use FluxEntiteSQL;

final class ConnecteurInfoService
{
    public function __construct(
        private readonly ConnecteurEntiteSQL $connecteurEntiteSQL,
        private readonly FluxEntiteSQL $fluxEntiteSQL,
    ) {
    }

    public function getInfo(int $id_ce): ?array
    {
        return $this->connecteurEntiteSQL->getInfo($id_ce) ?: null;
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
