<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

use ActionExecutorFactory;
use ActionPossible;
use Exception;
use ForbiddenException;
use NotFoundException;
use UnrecoverableException;

final class ConnecteurActionExecutionService
{
    public function __construct(
        private readonly ConnecteurInfoService $connecteurInfoService,
        private readonly ConnecteurDefinitionService $connecteurDefinitionService,
        private readonly ActionPossible $actionPossible,
        private readonly ActionExecutorFactory $actionExecutorFactory,
    ) {
    }

    /**
     * @throws Exception
     */
    public function getPossibleActions(int $id_ce, int $id_u): array
    {
        return $this->actionPossible->getActionPossibleOnConnecteur($id_ce, $id_u);
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws Exception
     */
    public function execute(
        int $id_ce,
        int $id_u,
        string $action_name,
        bool $from_api = false,
        array $action_params = [],
    ): ConnecteurActionResult {
        $this->checkActionPossible($id_ce, $id_u, $action_name);

        $result = $this->actionExecutorFactory->executeOnConnecteur(
            $id_ce,
            $id_u,
            $action_name,
            $from_api,
            $action_params
        );
        return new ConnecteurActionResult((bool)$result, (string)$this->actionExecutorFactory->getLastMessage());
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function displayChoice(int $id_ce, int $id_u, string $field_name, bool $from_api = false): mixed
    {
        $connecteur_info = $this->connecteurInfoService->getInfo($id_ce);
        if ($connecteur_info === null) {
            throw new UnrecoverableException("Ce connecteur n'existe pas.");
        }
        $action_name = $this->connecteurDefinitionService->getChoiceActionName($connecteur_info, $field_name);

        $result = $this->actionExecutorFactory->displayChoiceOnConnecteur(
            $id_ce,
            $id_u,
            $action_name,
            $field_name,
            $from_api
        );
        // The API returns the choices as they are, even false
        if (!$from_api && !$result) {
            throw new UnrecoverableException((string)$this->actionExecutorFactory->getLastMessage());
        }
        return $result;
    }

    /**
     * @throws NotFoundException
     * @throws ForbiddenException
     * @throws Exception
     */
    private function checkActionPossible(int $id_ce, int $id_u, string $action_name): void
    {
        if (!$this->hasDefinition($id_ce)) {
            throw new NotFoundException('Impossible de trouver le connecteur');
        }
        if (!$this->actionPossible->isActionPossibleOnConnecteur($id_ce, $id_u, $action_name)) {
            throw new ForbiddenException(
                "L'action « $action_name »  n'est pas permise : " . $this->actionPossible->getLastBadRule()
            );
        }
        // isActionPossibleOnConnecteur() accepts an action which does not exist
        if (!in_array($action_name, $this->getPossibleActions($id_ce, $id_u), true)) {
            throw new NotFoundException("L'action $action_name n'existe pas");
        }
    }

    private function hasDefinition(int $id_ce): bool
    {
        $connecteur_info = $this->connecteurInfoService->getInfo($id_ce);
        if ($connecteur_info === null) {
            return false;
        }
        return $this->connecteurDefinitionService->exists(
            (string)$connecteur_info['id_connecteur'],
            (bool)$connecteur_info['global']
        );
    }
}
