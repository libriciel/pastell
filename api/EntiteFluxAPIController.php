<?php

use Pastell\Service\Connecteur\AssociatedConnecteurActionService;
use Pastell\Service\Connecteur\ConnecteurAssociationService;
use Pastell\Service\Connecteur\FluxConnecteurListService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;

class EntiteFluxAPIController extends BaseAPIController
{
    private const RESOURCE_ACTION = 'action';
    private const RESOURCE_CONNECTEUR = 'connecteur';

    public function __construct(
        private readonly EntityInfoService $entityInfoService,
        private readonly FluxConnecteurListService $fluxConnecteurListService,
        private readonly ConnecteurAssociationService $connecteurAssociationService,
        private readonly AssociatedConnecteurActionService $associatedConnecteurActionService,
    ) {
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function get()
    {
        $id_e = $this->getCheckedEntityId();
        $flux = $this->getFromRequest('flux', null);
        $type = $this->getFromRequest('type', null);

        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);

        $association_list = $this->fluxConnecteurListService->getAssociationList($id_e, $flux, $type);
        foreach ($association_list as $i => $association_info) {
            $association_list[$i]['id_fe'] = (string)$association_info['id_fe'];
            $association_list[$i]['id_e'] = (string)$association_info['id_e'];
            $association_list[$i]['id_ce'] = (string)$association_info['id_ce'];
        }
        return $association_list;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function post()
    {
        return match ($this->getFromQueryArgs(3)) {
            self::RESOURCE_ACTION => $this->executeAction(),
            self::RESOURCE_CONNECTEUR => $this->associateConnecteur(),
            default => false,
        };
    }

    /**
     * @deprecated 4.1.27 Use post() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function postConnecteur(): array
    {
        return $this->associateConnecteur();
    }

    /**
     * @deprecated 4.1.27 Use post() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function postAction(): array
    {
        return $this->executeAction();
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    public function delete(): array
    {
        $id_e = $this->getCheckedEntityId();
        $id_fe = $this->getFromRequest('id_fe');

        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $this->connecteurAssociationService->deleteConnecteurAssociationById_fe($id_fe, $id_e, $this->getUserId());
        return ['result' => self::RESULT_OK];
    }

    private function getUserId(): int
    {
        return (int)$this->getUtilisateurId();
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getCheckedEntityId(): int
    {
        $id_e = $this->getFromQueryArgs(0) ?: 0;
        if ($id_e && $this->entityInfoService->getInfo((int)$id_e) === null) {
            throw new NotFoundException("L'entité $id_e n'existe pas");
        }
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        return (int)$id_e;
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function associateConnecteur(): array
    {
        $id_e = $this->getCheckedEntityId();
        $flux = (string)$this->getFromQueryArgs(2);
        $id_ce = (int)$this->getFromQueryArgs(4);
        $type = (string)$this->getFromRequest('type');
        $num_same_type = (int)$this->getFromRequest('num_same_type', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::EDITION);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION);

        $id_fe = $this->connecteurAssociationService->addConnecteurAssociation(
            $id_e,
            $id_ce,
            $type,
            $this->getUserId(),
            $flux,
            $num_same_type
        );
        return ['id_fe' => (string)$id_fe];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function executeAction(): array
    {
        $id_e = $this->getCheckedEntityId();
        $flux = (string)$this->getFromQueryArgs(2);
        $type = (string)$this->getFromRequest('type');
        $action = (string)$this->getFromRequest('action');
        $action_params = $this->getFromRequest('action_params', []);

        $this->checkDroitFor($id_e, DroitService::DROIT_CONNECTEUR, DroitType::ACTION);

        $message = $this->associatedConnecteurActionService->executeFromApi(
            $id_e,
            $this->getUserId(),
            $flux,
            $type,
            $action,
            $action_params
        );
        return ['result' => true, 'message' => $message];
    }
}
