<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use Exception;
use Pastell\Service\Connecteur\AssociatedConnecteurActionService;
use PastellTestCase;
use UnrecoverableException;

final class AssociatedConnecteurActionServiceTest extends PastellTestCase
{
    /**
     * @throws Exception
     */
    private function executeAction(string $action, string $connecteur_type = 'test'): mixed
    {
        return $this->getObjectInstancier()->getInstance(AssociatedConnecteurActionService::class)
            ->executeFromApi(self::ID_E_COL, self::ID_U_ADMIN, 'test', $connecteur_type, $action);
    }

    private function associateConnecteur(): void
    {
        $id_ce = $this->createConnector('test', 'Connecteur de test')['id_ce'];
        $this->associateFluxWithConnector($id_ce, 'test', 'test');
    }

    /**
     * @throws Exception
     */
    public function testExecute(): void
    {
        $this->associateConnecteur();

        self::assertSame('OK !', $this->executeAction('ok'));
    }

    /**
     * @throws Exception
     */
    public function testExecuteFailure(): void
    {
        $this->associateConnecteur();

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Fail !');
        $this->executeAction('fail');
    }

    /**
     * @throws Exception
     */
    public function testActionNotPossible(): void
    {
        $this->associateConnecteur();

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage(
            "L'action « not_possible »  n'est pas permise : internal-action n'est pas vérifiée"
        );
        $this->executeAction('not_possible');
    }

    /**
     * @throws Exception
     */
    public function testWithoutAssociation(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le connecteur de type SAE n'existe pas pour le flux test.");
        $this->executeAction('ok', 'SAE');
    }
}
