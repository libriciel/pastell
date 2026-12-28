<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

use ActionExecutorFactory;
use ActionPossible;
use Exception;
use UnrecoverableException;

final class AssociatedConnecteurActionService
{
    private const NUM_SAME_TYPE = 0;

    public function __construct(
        private readonly FluxConnecteurListService $fluxConnecteurListService,
        private readonly ActionPossible $actionPossible,
        private readonly ActionExecutorFactory $actionExecutorFactory,
    ) {
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function executeFromApi(
        int $id_e,
        int $id_u,
        string $flux,
        string $connecteur_type,
        string $action,
        array $action_params = [],
    ): mixed {
        $connecteur_info = $this->fluxConnecteurListService->getAssociatedConnecteur(
            $id_e,
            $flux,
            $connecteur_type,
            self::NUM_SAME_TYPE
        );
        if ($connecteur_info === null) {
            throw new UnrecoverableException(
                "Le connecteur de type $connecteur_type n'existe pas pour le flux $flux."
            );
        }

        $id_ce = (int)$connecteur_info['id_ce'];
        if (!$this->actionPossible->isActionPossibleOnConnecteur($id_ce, $id_u, $action)) {
            throw new UnrecoverableException(
                "L'action « $action »  n'est pas permise : " . $this->actionPossible->getLastBadRule()
            );
        }

        $result = $this->actionExecutorFactory->executeOnConnecteur($id_ce, $id_u, $action, true, $action_params);
        $message = $this->actionExecutorFactory->getLastMessage();
        if (!$result) {
            throw new UnrecoverableException((string)$message);
        }
        return $message;
    }
}
