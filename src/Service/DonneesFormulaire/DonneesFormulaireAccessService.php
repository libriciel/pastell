<?php

declare(strict_types=1);

namespace Pastell\Service\DonneesFormulaire;

use NotFoundException;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Document\DocumentEmailService;
use Pastell\Service\Document\DocumentInfoService;
use Pastell\Service\Document\DocumentRoleService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;

final class DonneesFormulaireAccessService
{
    public function __construct(
        private readonly DocumentEmailService $documentEmailService,
        private readonly DocumentInfoService $documentInfoService,
        private readonly DocumentRoleService $documentRoleService,
        private readonly DroitService $droitService,
        private readonly ConnecteurInfoService $connecteurInfoService,
    ) {
    }

    /**
     * @throws NotFoundException
     */
    public function hasDocumentDroit(int $id_u, int $id_e, string $id_d, DroitType $droitType): bool
    {
        // A secure mail response inherits the rights of its document_email, issue #1703
        $document_info = $this->documentEmailService->getDocumentEmailFromIdReponse($id_d)
            ?: $this->documentInfoService->getInfo($id_d);
        if ($document_info === null) {
            return false;
        }

        return $this->droitService->hasDroitFor($id_u, $id_e, $document_info['type'], $droitType)
            && $this->documentRoleService->getRole($id_e, $document_info['id_d']);
    }

    /**
     * @throws NotFoundException
     */
    public function hasDocumentAccess(?int $id_u, int $id_e, string $id_d, string $key, DroitType $droitType): bool
    {
        return ($id_u !== null && $this->hasDocumentDroit($id_u, $id_e, $id_d, $droitType))
            || $this->documentEmailService->isResponseOfKey($id_d, $key);
    }

    /**
     * @throws NotFoundException
     */
    public function hasConnecteurDroit(?int $id_u, int $id_ce, DroitType $droitType): bool
    {
        if ($id_u === null) {
            return false;
        }
        $connecteur_info = $this->connecteurInfoService->getInfo($id_ce);
        if (!$connecteur_info) {
            return false;
        }

        return $this->droitService->hasDroitFor(
            $id_u,
            (int) $connecteur_info['id_e'],
            DroitService::DROIT_CONNECTEUR,
            $droitType,
        );
    }
}
