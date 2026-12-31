<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use ConflictException;
use Exception;
use NotFoundException;
use Pastell\Service\Entite\EntityHierarchyService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\TokenGenerator;
use PastellLogger;
use RoleDroit;
use UnrecoverableException;

final class AdminUserService
{
    public const ADMIN_ROLE = 'admin';
    private const ADMIN_ROLE_LIBELLE = 'Administrateur';
    private const ADMIN_NAME = 'admin';
    private const EXCLUDED_DROIT_PATTERN_LIST = ['-destinataire:', '-reponse:', 'changement-email:'];

    public function __construct(
        private readonly RoleService $roleService,
        private readonly RoleDroit $roleDroit,
        private readonly EntityHierarchyService $entityHierarchyService,
        private readonly UserCreationService $userCreationService,
        private readonly UtilisateurRoleService $utilisateurRoleService,
        private readonly UserInfoService $userInfoService,
        private readonly UserUpdateService $userUpdateService,
        private readonly TokenGenerator $tokenGenerator,
        private readonly PastellLogger $pastellLogger,
    ) {
    }

    public function refreshAdminRole(): void
    {
        $this->roleService->saveRole(self::ADMIN_ROLE, self::ADMIN_ROLE_LIBELLE);
        foreach ($this->roleDroit->getAllDroit() as $droit) {
            if (!$this->isExcludedDroit($droit)) {
                $this->roleService->addDroit(self::ADMIN_ROLE, $droit);
            }
        }
        $this->entityHierarchyService->updateAllAncestors();
    }

    /**
     * @throws UnrecoverableException
     * @throws ConflictException
     * @throws Exception
     */
    public function create(string $login, string $email, string $password): int
    {
        $this->refreshAdminRole();
        $id_u = $this->userCreationService->create(
            $login,
            $email,
            self::ADMIN_NAME,
            self::ADMIN_NAME,
            RootEntity::ID_E,
            $password
        );
        $this->utilisateurRoleService->addRole($id_u, self::ADMIN_ROLE, RootEntity::ID_E);
        return $id_u;
    }

    /**
     * @throws NotFoundException
     */
    public function createOrUpdate(string $login, string $email): void
    {
        $user_info = $this->userInfoService->getInfoByLogin($login);
        if ($user_info) {
            $this->pastellLogger->info("L'utilisateur $login existe déjà");
            $this->userUpdateService->updateEmail((int)$user_info['id_u'], $email);
            $this->pastellLogger->info("Mise à jour de l'utilisateur $login.");
            return;
        }

        $this->pastellLogger->info("L'utilisateur $login n'existe pas.");
        $password = $this->tokenGenerator->generate();
        try {
            $this->create($login, $email, $password);
        } catch (Exception $exception) {
            $this->pastellLogger->error("Erreur lors de la création de l'utilisateur :  " . $exception->getMessage());
            return;
        }
        $this->pastellLogger->info("Mot de passe de l'administrateur : " . $password);
        $this->pastellLogger->info("Création de l'utilisateur $login OK");
    }

    private function isExcludedDroit(string $droit): bool
    {
        foreach (self::EXCLUDED_DROIT_PATTERN_LIST as $excluded_droit_pattern) {
            if (str_contains($droit, $excluded_droit_pattern)) {
                return true;
            }
        }
        return false;
    }
}
