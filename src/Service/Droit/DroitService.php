<?php

namespace Pastell\Service\Droit;

use DocumentTypeFactory;
use EntiteSQL;
use NotFoundException;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use UtilisateurSQL;

class DroitService
{
    /**
     * @deprecated 4.1.21 Use DroitType::LECTURE instead
     */
    public const DROIT_LECTURE = 'lecture';

    /**
     * @deprecated 4.1.21 Use DroitType::EDITION instead
     */
    public const DROIT_ECRITURE = 'edition';

    /**
     * @deprecated 4.1.21 Use DroitType::ACTION instead
     */
    public const DROIT_ACTION = 'action';

    /**
     * @deprecated 4.1.21 Use DroitType::CREATION instead
     */
    public const DROIT_CREATION = 'creation';

    /**
     * @deprecated 4.1.21 Use DroitType::SUPPRESSION instead
     */
    public const DROIT_SUPPRESSION = 'suppression';

    public const DROIT_CONNECTEUR = 'connecteur';
    public const DROIT_SYSTEM = 'system';
    public const DROIT_ENTITE = 'entite';
    public const DROIT_UTILISATEUR = 'utilisateur';
    public const DROIT_DAEMON = 'daemon';
    public const DROIT_JOURNAL = 'journal';
    public const DROIT_ROLE = 'role';
    public const DROIT_ANNUAIRE = 'annuaire';

    public const AUCUN_DROIT = 'aucun droit';

    public function __construct(
        private readonly UtilisateurRoleService $utilisateurRoleService,
        private readonly DocumentTypeFactory $documentTypeFactory,
        private readonly EntiteSQL $entiteSQL,
        private readonly UtilisateurSQL $utilisateurSQL,
        private readonly bool $connectorActionPermission,
    ) {
    }


    /**
     * @deprecated 4.1.21 Use DroitService::getDroitFor() instead
     */
    public static function getDroitLecture(string $part): string
    {
        return self::getDroitFor($part, DroitType::LECTURE);
    }

    /**
     * @deprecated 4.1.21 Use DroitService::getDroitFor() instead
     */
    public static function getDroitEdition(string $part): string
    {
        return self::getDroitFor($part, DroitType::EDITION);
    }

    /**
     * @deprecated 4.1.21 Use DroitService::getDroitFor() instead
     */
    public function getActionPermission(string $part): string
    {
        if ($this->connectorActionPermission) {
            return self::getDroitFor($part, DroitType::ACTION);
        }
        return self::getDroitFor($part, DroitType::EDITION);
    }

    /**
     * @param $id_u (pas possible de typer int. Authentification::getId() peut retourner false)
     * @param string $droit
     * @param $id_e (pas possible de typer int. Peut être '' EntiteControler::doEditionAction)
     * @return bool
     * @deprecated 4.1.21 Use hasDroitFor() instead
     */
    public function hasDroit($id_u, string $droit, $id_e): bool
    {
        if ($id_u == 0) {
            return true;
        }
        if ($this->isRestrictedDroit($droit)) {
            return false;
        }
        return \in_array($droit, $this->utilisateurRoleService->getDroitsForEntite($id_u, $id_e), true);
    }

    /**
     * @deprecated 4.1.21 Use hasOneDroitFor() instead
     */
    public function hasOneDroit(int $id_u, string $droit): bool
    {
        if ($this->isRestrictedDroit($droit)) {
            return false;
        }
        return in_array($droit, $this->utilisateurRoleService->getAllDroit($id_u), true);
    }

    public function hasOneDroitFor(int $id_u, string $droit_id, DroitType $droit_type): bool
    {
        $droit = self::getDroitFor($droit_id, $droit_type);
        if ($this->isRestrictedDroit($droit)) {
            return false;
        }
        return in_array($droit, $this->utilisateurRoleService->getAllDroit($id_u), true);
    }

    public function hasAdministrationAccess(int $id_u): bool
    {
        return $this->hasOneDroitFor($id_u, self::DROIT_ENTITE, DroitType::EDITION)
            || $this->hasOneDroitFor($id_u, self::DROIT_ANNUAIRE, DroitType::EDITION);
    }

    public function getAllDocumentLecture(int $id_u, int $id_e): array
    {
        $liste_type = [];
        foreach ($this->utilisateurRoleService->getDroitsForEntite($id_u, $id_e) as $droit) {
            if (!preg_match('/^(.*):' . DroitType::LECTURE->value . '$/', $droit, $matches)) {
                continue;
            }
            $type = $matches[1];
            if (!$this->documentTypeFactory->isRestrictedFlux($type)) {
                $liste_type[] = $type;
            }
        }
        return $liste_type;
    }

    /**
     * @throws NotFoundException
     */
    public function getPartsWithLecture(int $id_u, ?int $id_e = null): array
    {
        $part_list = [];
        foreach ($this->getUnrestrictedDroits($id_u) as $droit) {
            if (!preg_match('/^(.*):' . DroitType::LECTURE->value . '$/u', $droit, $matches)) {
                continue;
            }
            if ($id_e !== null && !$this->hasDroitFor($id_u, $id_e, $matches[1], DroitType::LECTURE)) {
                continue;
            }
            $part_list[] = $matches[1];
        }
        return $part_list;
    }

    /**
     * @param $id_u (pas possible de typer. Authentification::getId() peut retourner false)
     * @param int $id_e
     * @return array
     */
    public function getUnrestrictedDroitsForEntite($id_u, int $id_e): array
    {
        $data = $this->utilisateurRoleService->getDroitsForEntite($id_u, $id_e);
        foreach ($data as $key => $droit) {
            if ($this->isRestrictedDroit($droit)) {
                unset($data[$key]);
            }
        }
        return array_values($data);
    }

    /**
     * @deprecated 4.1.24 Use DroitService::getUnrestrictedDroitsForEntite() instead
     */
    public function getAllDroitEntite($id_u, int $id_e): array
    {
        return $this->getUnrestrictedDroitsForEntite($id_u, $id_e);
    }

    public function getUnrestrictedDroits(int $id_u): array
    {
        $data = $this->utilisateurRoleService->getAllDroit($id_u);
        foreach ($data as $key => $droit) {
            if ($this->isRestrictedDroit($droit)) {
                unset($data[$key]);
            }
        }
        return array_values($data);
    }

    /**
     * @deprecated 4.1.24 Use DroitService::getUnrestrictedDroits() instead
     */
    public function getAllDroit(int $id_u): array
    {
        return $this->getUnrestrictedDroits($id_u);
    }

    /**
     * @deprecated 4.1.21 Use DroitService::hasDroitFor() instead
     */
    public function hasDroitConnecteurLecture(int $id_e, int $id_u): bool
    {
        return $this->hasDroit($id_u, self::getDroitFor(self::DROIT_CONNECTEUR, DroitType::LECTURE), $id_e);
    }

    /**
     * @deprecated 4.1.21 Use DroitService::hasDroitFor() instead
     */
    public function hasDroitConnecteurEdition(int $id_e, int $id_u): bool
    {
        return $this->hasDroit($id_u, self::getDroitFor(self::DROIT_CONNECTEUR, DroitType::EDITION), $id_e);
    }

    /**
     * @deprecated 4.1.21 Use DroitService::hasDroitFor() instead
     */
    public function hasConnectorActionPermission(int $entityId, int $userId): bool
    {
        return $this->hasDroit($userId, $this->getActionPermission(self::DROIT_CONNECTEUR), $entityId);
    }

    /**
     * @deprecated 4.1.21 Use DroitService::hasDroitFor() instead
     */
    public function hasDroitUtilisateurLecture(int $id_e, int $id_u): bool
    {
        return $this->hasDroit($id_u, self::getDroitFor(self::DROIT_UTILISATEUR, DroitType::LECTURE), $id_e);
    }

    public function clearRestrictedDroit(array $all_droit): array
    {
        foreach ($all_droit as $sql_droit => $checked) {
            if ($this->isRestrictedDroit($sql_droit)) {
                unset($all_droit[$sql_droit]);
            }
        }
        return $all_droit;
    }

    public function isRestrictedDroit(string $droit): bool
    {
        list($part) = explode(":", $droit);
        return $this->documentTypeFactory->isRestrictedFlux($part);
    }

    public function clearRestrictedConnecteur(array $list_connecteur, bool $global = false): array
    {
        if ($global) {
            foreach ($list_connecteur as $key => $connecteur) {
                if ($this->isRestrictedConnecteur($connecteur['id_connecteur'], true)) {
                    unset($list_connecteur[$key]);
                }
            }
        } else {
            foreach ($list_connecteur as $key => $connecteur) {
                if ($this->isRestrictedConnecteur($connecteur['id_connecteur'])) {
                    unset($list_connecteur[$key]);
                }
            }
        }
        return $list_connecteur;
    }

    public function isRestrictedConnecteur(string $id_connecteur, bool $global = false): bool
    {
        return $this->documentTypeFactory->isRestrictedConnecteur($id_connecteur, $global);
    }

    public static function getDroitFor(string $droit_id, DroitType $droit_type): string
    {
        return \sprintf('%s:%s', $droit_id, $droit_type->value);
    }

    /**
     * @throws NotFoundException
     */
    public function hasDroitFor($id_u, int $id_e, string $droit_id, DroitType $droit_type): bool
    {
        //DroitType::ACTION feature flag, delete in 5.0
        if ($droit_type === DroitType::ACTION && !$this->connectorActionPermission) {
            $droit_type = DroitType::EDITION;
        }

        $droit = self::getDroitFor($droit_id, $droit_type);

        if ($id_e !== RootEntity::ID_E && !$this->entiteSQL->getInfo($id_e)) {
            throw new NotFoundException("L'entité $id_e n'existe pas");
        }

        if ($id_u === 0) {
            return true;
        }

        if (!$this->utilisateurSQL->getInfo($id_u)) {
            return false;
        }

        if ($this->isRestrictedDroit($droit)) {
            return false;
        }

        return in_array($droit, $this->utilisateurRoleService->getDroitsForEntite($id_u, $id_e), true);
    }
}
