<?php

use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Utilisateur\UserCertificateService;
use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UserUpdateService;
use Pastell\Service\Utilisateur\UtilisateurDeletionService;
use Pastell\Service\Utilisateur\UtilisateurListService;
use Pastell\Service\Utilisateur\UserTokenService;

class UtilisateurAPIController extends BaseAPIController
{
    public function __construct(
        private readonly UserCreationService $userCreationService,
        private readonly UserUpdateService $userUpdateService,
        private readonly UtilisateurDeletionService $utilisateurDeletionService,
        private readonly UserTokenService $userTokenService,
        private readonly UserInfoService $userInfoService,
        private readonly UserCertificateService $userCertificateService,
        private readonly UtilisateurListService $utilisateurListService,
    ) {
    }

    /**
     * @throws NotFoundException
     */
    private function verifExists(int $id_u): array
    {
        $user_info = $this->userInfoService->getInfo($id_u);
        if (!$user_info) {
            throw new NotFoundException("L'utilisateur n'existe pas : {id_u=$id_u}");
        }
        return $user_info;
    }

    /**
     * @return array
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function get()
    {
        if ($this->getFromQueryArgs(0)) {
            if ($this->getFromQueryArgs(0) === 'token') {
                return $this->getUserToken();
            }
            return $this->detail();
        }

        $id_e = $this->getFromRequest('id_e', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);

        $listUtilisateur = $this->utilisateurListService->getAllByBaseEntite((int) $id_e);
        $result = [];
        if ($listUtilisateur) {
            // Création d'un nouveau tableau pour ne retourner que les valeurs retenues
            foreach ($listUtilisateur as $id_u => $utilisateur) {
                $result[$id_u] = [
                    'id_u' => (string)$utilisateur['id_u'],
                    'login' => $utilisateur['login'],
                    'email' => $utilisateur['email'],
                    'active' => (bool)$utilisateur['is_enabled']
                ];
            }
        }
        return $result;
    }

    /**
     * @return array
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function detail()
    {
        $id_u = $this->getFromQueryArgs(0);

        $info = $this->getDetailInfoForAPI((int)$id_u);

        return $info;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getDetailInfoForAPI(int $id_u): array
    {
        $infoUtilisateur = $this->verifExists($id_u);
        $this->checkDroitFor($infoUtilisateur['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);

        $result = [];
        $result['id_u'] = (string)$infoUtilisateur['id_u'];
        $result['login'] = $infoUtilisateur['login'];
        $result['nom'] = $infoUtilisateur['nom'];
        $result['prenom'] = $infoUtilisateur['prenom'];
        $result['email'] = $infoUtilisateur['email'];
        $result['certificat'] = $infoUtilisateur['certificat'];
        $result['id_e'] = (string)$infoUtilisateur['id_e'];
        $result['active'] = (bool)$infoUtilisateur['is_enabled'];

        return $result;
    }


    /**
     * @throws ForbiddenException
     * @throws ConflictException
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws Exception
     */
    public function post(): array
    {
        if ($this->getFromQueryArgs(0) === 'token') {
            return $this->postUserToken();
        }
        $id_e = $this->getFromRequest('id_e', 0);
        $id_u = $this->getFromQueryArgs(0);

        if ($id_u !== false) {
            $user_info = $this->verifExists((int)$id_u);
            $this->checkDroitFor($user_info['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
            $action = $this->getFromQueryArgs(1);
            if ($action === 'activate') {
                $this->userUpdateService->enable((int) $id_u);
            } elseif ($action === 'deactivate') {
                if ($id_u == $this->getUtilisateurId()) {
                    throw new UnrecoverableException('Vous ne pouvez pas désactiver votre compte utilisateur.');
                }

                $this->userUpdateService->disable((int) $id_u);
            } elseif ($action === 'token') {
                if (!$user_info['is_api']) {
                    throw new ForbiddenException('Les jetons ne peuvent être créés que pour des utilisateurs de type API');
                }
                return $this->postUserToken((int)$id_u);
            } else {
                throw new UnrecoverableException('Cette action n\'existe pas.');
            }
            return $this->detail();
        }

        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::CREATION);

        if ($this->getFromRequest('is_api')) {
            $id_u = $this->userCreationService->createAPI(
                $this->getFromRequest('login'),
                (int)$id_e,
                $this->getFromRequest('nom'),
                $this->getFromRequest('prenom'),
            );
        } else {
            $id_u = $this->userCreationService->create(
                $this->getFromRequest('login'),
                $this->getFromRequest('email'),
                $this->getFromRequest('prenom'),
                $this->getFromRequest('nom'),
                (int)$id_e,
                $this->getFromRequest('password', null),
                $this->getFileUploader()->getFileContent('certificat') ?: null,
            );
        }
        return $this->getDetailInfoForAPI($id_u);
    }

    /**
     * @throws ForbiddenException
     * @throws ConflictException
     * @throws UnrecoverableException
     * @throws NotFoundException
     */
    public function patch(): array
    {
        $createUtilisateur = $this->getFromRequest('create');
        if ($createUtilisateur) {
            return $this->post();
        }

        $data = $this->getRequest();
        $data['id_u'] = $this->getFromQueryArgs(0);

        $infoUtilisateurExistant = $this->userInfoService->getUserFromData($data);

        $currentEntityId = (int)$infoUtilisateurExistant['id_e'];
        $this->checkDroitFor($currentEntityId, DroitService::DROIT_UTILISATEUR, DroitType::EDITION);

        $id_e = (int)$this->getFromRequest('id_e', $currentEntityId);
        if ($id_e !== $currentEntityId) {
            $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
        }

        // Modification de l'utilisateur chargé avec les infos passées par l'API
        foreach ($data as $key => $newValeur) {
            if (array_key_exists($key, $infoUtilisateurExistant)) {
                $infoUtilisateurExistant[$key] = $newValeur;
            }
        }

        $id_u = (int)$infoUtilisateurExistant['id_u'];
        $login = $infoUtilisateurExistant['login'];
        $nom = $infoUtilisateurExistant['nom'];
        $prenom = $infoUtilisateurExistant['prenom'];
        $certificat_content = $this->getFileUploader()->getFileContent('certificat') ?: null;

        if ($infoUtilisateurExistant['is_api']) {
            $this->userUpdateService->updateAPI($id_u, $login, $prenom, $nom, $id_e, $certificat_content);
        } else {
            $this->userUpdateService->update(
                $id_u,
                $login,
                $infoUtilisateurExistant['email'],
                $prenom,
                $nom,
                $id_e,
                $this->getFromRequest('password', null),
                $certificat_content
            );
        }

        // Si le certificat n'est pas passé, il faut le supprimer de l'utilisateur
        // Faut-il garder ce comportement ou faire des webservices dédiés à la gestion des certificats (au moins la suppression) ?
        if (!$certificat_content && ! $this->getFromRequest('dont_delete_certificate_if_empty', false)) {
            $this->userCertificateService->removeCertificate($id_u);
        }

        $result = $this->getDetailInfoForAPI($id_u);
        $result['result'] = self::RESULT_OK;
        return $result;
    }

    /**
     * @return array
     * @throws Exception
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function delete(): array
    {
        if ($this->getFromQueryArgs(0) === 'token') {
            return $this->deleteUserToken();
        }

        $id_u = $this->getFromQueryArgs(0);
        if ($id_u !== false && $this->getFromQueryArgs(1) === 'token') {
            $this->verifExists((int)$id_u);
            return $this->deleteUserToken((int)$id_u);
        }

        $data['id_u'] = $id_u;
        $data['login'] = $this->getFromRequest('login');

        $infoUtilisateur = $this->userInfoService->getUserFromData($data);

        $this->checkDroitFor($infoUtilisateur['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);

        $this->utilisateurDeletionService->delete((int)$infoUtilisateur['id_u']);

        $result['result'] = self::RESULT_OK;
        return $result;
    }

    private function getUserToken(): array
    {
        $id_u = $this->getUtilisateurId();
        $tokens = $this->userTokenService->getTokens($id_u);
        foreach ($tokens as $key => $token) {
            $tokens[$key] = $this->changeIdToString($token);
        }
        return $tokens;
    }

    private function changeIdToString(array $token): array
    {
        $token['id'] = strval($token['id']);
        $token['id_u'] = strval($token['id_u']);
        return $token;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    private function postUserToken(?int $id_u = null): array
    {
        if ($id_u !== null && $this->getFromQueryArgs(3) === 'renew') {
            return $this->renewUserToken($id_u);
        }
        if ($id_u === null && $this->getFromQueryArgs(2) === 'renew') {
            return $this->renewUserToken();
        }

        $id_u = $id_u ?? $this->getUtilisateurId();
        $name = $this->getFromRequest('name') ?: null;
        $expiration = $this->getFromRequest('expiration') ?: null;

        if ($name === null) {
            throw new \RuntimeException('Le nom du token est obligatoire');
        }

        if ($expiration !== null) {
            $this->userTokenService->validateExpiration($expiration);
        }

        $token = $this->userTokenService->createToken($id_u, $name, $expiration);
        return $this->getTokenInfo($token);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function deleteUserToken(?int $id_u = null): array
    {
        if ($id_u !== null) {
            $tokenId = $this->getFromQueryArgs(2);
            $infoUtilisateur = $this->verifExists($id_u);
            $this->checkDroitFor($infoUtilisateur['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
            if (!$infoUtilisateur['is_api']) {
                throw new ForbiddenException('Les jetons ne peuvent être supprimés que pour des utilisateurs de type API');
            }
        } else {
            $tokenId = $this->getFromQueryArgs(1);
            $id_u = $this->getUtilisateurId();
        }
        $tokenOwner = $this->userTokenService->getUser($tokenId);
        if ($tokenOwner !== $id_u) {
            throw new ForbiddenException('Impossible de supprimer ce jeton');
        }
        $this->userTokenService->deleteToken($tokenId);
        header_wrapper('HTTP/1.1 204 No Content');
        return ['result' => self::RESULT_OK];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function renewUserToken(?int $id_u = null): array
    {
        if ($id_u !== null) {
            $infoUtilisateur = $this->verifExists($id_u);
            $this->checkDroitFor($infoUtilisateur['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
            $tokenId = $this->getFromQueryArgs(2);
        } else {
            $tokenId = $this->getFromQueryArgs(1);
            $id_u = $this->getUtilisateurId();
        }
        $tokenOwner = $this->userTokenService->getUser($tokenId);
        if ($tokenOwner !== $id_u) {
            throw new ForbiddenException('Impossible de renouveler ce jeton');
        }
        $token = $this->userTokenService->renewToken($tokenId);
        return $this->getTokenInfo($token);
    }

    private function getTokenInfo($token): array
    {
        $info = $this->userTokenService->getTokenInfo($token);
        $info['token'] = $token;
        return $this->changeIdToString($info);
    }
}
