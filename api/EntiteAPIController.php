<?php

use Pastell\Service\Droit\DroitType;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Entite\EntiteDeletionService;
use Pastell\Service\Entite\EntityCreationService;
use Pastell\Service\Entite\EntityHierarchyService;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\EntityUpdateService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;

final class EntiteAPIController extends BaseAPIController
{
    private const ACTION_ACTIVATE = 'activate';
    private const ACTION_DEACTIVATE = 'deactivate';
    private const KEY_ENTITE_MERE = 'entite_mere';
    private const KEY_CENTRE_DE_GESTION = 'centre_de_gestion';

    public function __construct(
        private readonly EntityCreationService $entityCreationService,
        private readonly EntityUpdateService $entityUpdateService,
        private readonly EntiteDeletionService $entiteDeletionService,
        private readonly UtilisateurEntiteService $utilisateurEntiteService,
        private readonly EntityInfoService $entityInfoService,
        private readonly EntityHierarchyService $entityHierarchyService,
    ) {
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function get()
    {
        $id_e = $this->getFromQueryArgs(0);
        if ($id_e) {
            return $this->getInfo((int)$id_e);
        }
        $is_active = $this->getFromRequest('is_active', null);

        $entity_list = $this->utilisateurEntiteService->getAllEntiteWithFille(
            $this->getUtilisateurId(),
            DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE),
            $is_active
        );

        foreach ($entity_list as $i => $entity_info) {
            $entity_list[$i]['id_e'] = (string)$entity_info['id_e'];
            $entity_list[$i]['centre_de_gestion'] = (string)$entity_info['centre_de_gestion'];
            $entity_list[$i]['is_active'] = (bool)$entity_info['is_active'];
        }
        return $entity_list;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getInfo(int $id_e): array
    {
        $entity_info = $this->entityInfoService->getInfo($id_e);
        if (!$entity_info) {
            throw new NotFoundException("L'entité $id_e n'a pas été trouvée");
        }

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);

        $children = [];
        foreach ($this->entityHierarchyService->getChildren($id_e) as $child_info) {
            $children[] = ['id_e' => (string)$child_info['id_e']];
        }

        return [
            'id_e' => (string)$entity_info['id_e'],
            'denomination' => $entity_info['denomination'],
            'siren' => $entity_info['siren'],
            'type' => $entity_info['type'],
            'entite_mere' => $entity_info['entite_mere'],
            'entite_fille' => $children,
            'centre_de_gestion' => (string)$entity_info['centre_de_gestion'],
            'is_active' => (bool)$entity_info['is_active'],
        ];
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    public function post()
    {
        $id_e = $this->getFromQueryArgs(0);
        if ($id_e !== false) {
            return $this->setActive((int)$id_e, (string)$this->getFromQueryArgs(1));
        }
        return $this->create();
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    private function setActive(int $id_e, string $action): array
    {
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        if ($action !== self::ACTION_ACTIVATE && $action !== self::ACTION_DEACTIVATE) {
            throw new UnrecoverableException("Cette action n'existe pas.");
        }

        $this->entityUpdateService->setActive($id_e, $action === self::ACTION_ACTIVATE);
        return $this->getInfo($id_e);
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    private function create(): array
    {
        $entite_mere = $this->getEntityIdFromRequest(self::KEY_ENTITE_MERE);
        $type = (string)$this->getFromRequest('type');
        $siren = (string)$this->getFromRequest('siren', '');
        $denomination = (string)$this->getFromRequest('denomination');
        $centre_de_gestion = $this->getEntityIdFromRequest(self::KEY_CENTRE_DE_GESTION);

        $this->checkDroitFor($entite_mere, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $id_e = $this->entityCreationService->create($denomination, $siren, $type, $entite_mere, $centre_de_gestion);
        return $this->getInfo($id_e);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function delete()
    {
        $entity_info = $this->entityInfoService->getEntityFromData([
            'id_e' => $this->getFromQueryArgs(0),
            'denomination' => $this->getFromRequest('denomination'),
        ]);
        $id_e = (int)$entity_info['id_e'];

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $this->entiteDeletionService->delete($id_e);
        return ['result' => self::RESULT_OK];
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws Exception
     */
    public function patch()
    {
        $patch_data = $this->getRequest();
        $patch_data['id_e'] = $this->getFromQueryArgs(0);

        foreach ([self::KEY_ENTITE_MERE, self::KEY_CENTRE_DE_GESTION] as $key) {
            // An empty value keeps the current one
            if (isset($patch_data[$key]) && $patch_data[$key] !== '') {
                $this->checkEntityIdFormat($key, $patch_data[$key]);
            }
        }

        $entity_info = $this->entityInfoService->getEntityFromData($patch_data);
        $id_e = (int)$entity_info['id_e'];

        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);
        $this->checkDroitFor(
            $this->entityUpdateService->getParentAfterPatch($entity_info, $patch_data),
            DroitService::DROIT_ENTITE,
            DroitType::EDITION
        );

        $this->entityUpdateService->patch($entity_info, $patch_data);

        $result = $this->getInfo($id_e);
        $result['result'] = self::RESULT_OK;
        return $result;
    }

    /**
     * @throws UnrecoverableException
     */
    private function getEntityIdFromRequest(string $key): int
    {
        $entity_id = $this->getFromRequest($key, RootEntity::ID_E);
        $this->checkEntityIdFormat($key, $entity_id);
        return (int)$entity_id;
    }

    /**
     * @throws UnrecoverableException
     */
    private function checkEntityIdFormat(string $key, mixed $entity_id): void
    {
        if (filter_var($entity_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => RootEntity::ID_E]]) === false) {
            throw new UnrecoverableException("Le paramètre $key doit être un identifiant d'entité");
        }
    }
}
