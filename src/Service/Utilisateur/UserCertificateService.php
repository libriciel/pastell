<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use CertificatConnexion;
use NotFoundException;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Utilities\Certificate;
use UtilisateurSQL;

final class UserCertificateService
{
    public function __construct(
        private readonly UtilisateurSQL $utilisateurSQL,
        private readonly DroitService $droitService,
        private readonly CertificatConnexion $certificatConnexion,
    ) {
    }

    public function setCertificate(int $id_u, Certificate $certificate): bool
    {
        if (!$certificate->isValid()) {
            return false;
        }
        $this->utilisateurSQL->updateCertificat($id_u, $certificate->getContent(), $certificate->getMD5());
        return true;
    }

    public function removeCertificate(int $id_u): void
    {
        $this->utilisateurSQL->removeCertificat($id_u);
    }

    public function countByCertificate(string $verif_number): int
    {
        return $this->utilisateurSQL->countByCertificat($verif_number);
    }

    public function getAllByCertificate(string $verif_number, int $offset, int $limit): array
    {
        return $this->utilisateurSQL->getAllByCertificat($verif_number, $offset, $limit);
    }

    /**
     * @throws NotFoundException
     */
    public function getReadableByCertificate(int $id_u, string $verif_number, int $offset, int $limit): array
    {
        $readable_user_list = [];
        foreach ($this->getAllByCertificate($verif_number, $offset, $limit) as $user_info) {
            if (
                $this->droitService->hasDroitFor(
                    $id_u,
                    (int)$user_info['id_e'],
                    DroitService::DROIT_UTILISATEUR,
                    DroitType::LECTURE
                )
            ) {
                $readable_user_list[] = $user_info;
            }
        }
        return $readable_user_list;
    }

    public function isLoginAllowed(int $id_u): bool
    {
        return (bool)$this->certificatConnexion->connexionGranted($id_u);
    }

    public function getIdFromClientCertificate(): ?int
    {
        $id_u = $this->certificatConnexion->autoConnect();
        return $id_u === false ? null : (int)$id_u;
    }

    public function getLoginFromClientCertificate(): ?string
    {
        $id_u = $this->getIdFromClientCertificate();
        if ($id_u === null) {
            return null;
        }
        $user_info = $this->utilisateurSQL->getInfo($id_u);
        return $user_info ? $user_info['login'] : null;
    }
}
