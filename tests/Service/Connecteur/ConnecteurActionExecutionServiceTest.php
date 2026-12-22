<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use ActionExecutorFactory;
use ActionPossible;
use Exception;
use ForbiddenException;
use NotFoundException;
use Pastell\Service\Connecteur\ConnecteurActionExecutionService;
use Pastell\Service\Connecteur\ConnecteurDefinitionService;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Entite\RootEntity;
use PastellTestCase;
use UnrecoverableException;

final class ConnecteurActionExecutionServiceTest extends PastellTestCase
{
    private const ID_CE_TEST = 12;

    private function getConnecteurActionExecutionService(): ConnecteurActionExecutionService
    {
        return $this->getObjectInstancier()->getInstance(ConnecteurActionExecutionService::class);
    }

    private function getServiceWithFailingDisplay(): ConnecteurActionExecutionService
    {
        $actionExecutorFactory = $this->createMock(ActionExecutorFactory::class);
        $actionExecutorFactory->method('displayChoiceOnConnecteur')->willReturn(false);
        $actionExecutorFactory->method('getLastMessage')->willReturn('Display failed');

        return new ConnecteurActionExecutionService(
            $this->getObjectInstancier()->getInstance(ConnecteurInfoService::class),
            $this->getObjectInstancier()->getInstance(ConnecteurDefinitionService::class),
            $this->getObjectInstancier()->getInstance(ActionPossible::class),
            $actionExecutorFactory,
        );
    }

    /**
     * @throws Exception
     */
    public function testGetPossibleActions(): void
    {
        self::assertSame(
            ['ok', 'fail', 'une_action_auto', 'une_action_long_auto', 'une_action_auto_fail'],
            $this->getConnecteurActionExecutionService()->getPossibleActions(self::ID_CE_TEST, self::ID_U_ADMIN)
        );
    }

    /**
     * @throws Exception
     */
    public function testExecute(): void
    {
        $connecteurActionResult = $this->getConnecteurActionExecutionService()
            ->execute(self::ID_CE_TEST, self::ID_U_ADMIN, 'ok');
        self::assertTrue($connecteurActionResult->success);
        self::assertSame('OK !', $connecteurActionResult->message);
    }

    /**
     * @throws Exception
     */
    public function testExecuteFailed(): void
    {
        $connecteurActionResult = $this->getConnecteurActionExecutionService()
            ->execute(self::ID_CE_TEST, self::ID_U_ADMIN, 'fail');
        self::assertFalse($connecteurActionResult->success);
        self::assertSame('Fail !', $connecteurActionResult->message);
    }

    /**
     * @throws Exception
     */
    public function testExecuteNotPermitted(): void
    {
        $this->expectException(ForbiddenException::class);
        $this->expectExceptionMessage(
            "L'action « not_possible »  n'est pas permise : internal-action n'est pas vérifiée"
        );
        $this->getConnecteurActionExecutionService()->execute(self::ID_CE_TEST, self::ID_U_ADMIN, 'not_possible');
    }

    /**
     * @throws Exception
     */
    public function testExecuteActionNotExists(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage("L'action foo n'existe pas");
        $this->getConnecteurActionExecutionService()->execute(self::ID_CE_TEST, self::ID_U_ADMIN, 'foo');
    }

    /**
     * @throws Exception
     */
    public function testExecuteUnknownConnecteur(): void
    {
        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Impossible de trouver le connecteur');
        $this->getConnecteurActionExecutionService()->execute(999, self::ID_U_ADMIN, 'ok');
    }

    /**
     * @throws Exception
     */
    public function testExecuteOnGlobalConnecteur(): void
    {
        $id_ce = (int)$this->createConnector('horodateur-interne', 'Horodateur', RootEntity::ID_E)['id_ce'];

        $connecteurActionResult = $this->getConnecteurActionExecutionService()
            ->execute($id_ce, self::ID_U_ADMIN, 'test-token');
        self::assertNotSame('', $connecteurActionResult->message);
    }

    /**
     * @throws Exception
     */
    public function testDisplayChoiceFromApi(): void
    {
        self::assertSame(
            ['pierre', 'feuille', 'ciseaux', 'lézard', 'Spock'],
            $this->getConnecteurActionExecutionService()
                ->displayChoice(self::ID_CE_TEST, self::ID_U_ADMIN, 'external_data', true)
        );
    }

    /**
     * @throws Exception
     */
    public function testDisplayChoiceFailedFromApi(): void
    {
        $choices = $this->getServiceWithFailingDisplay()
            ->displayChoice(self::ID_CE_TEST, self::ID_U_ADMIN, 'external_data', true);
        self::assertFalse($choices);
    }

    /**
     * @throws Exception
     */
    public function testDisplayChoiceFailed(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Display failed');
        $this->getServiceWithFailingDisplay()->displayChoice(self::ID_CE_TEST, self::ID_U_ADMIN, 'external_data');
    }

    /**
     * @throws Exception
     */
    public function testDisplayChoiceUnknownField(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le champ foo n'existe pas");
        $this->getConnecteurActionExecutionService()->displayChoice(self::ID_CE_TEST, self::ID_U_ADMIN, 'foo');
    }

    /**
     * @throws Exception
     */
    public function testDisplayChoiceUnknownConnecteur(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Ce connecteur n'existe pas.");
        $this->getConnecteurActionExecutionService()->displayChoice(999, self::ID_U_ADMIN, 'external_data');
    }
}
