<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use ConnecteurEntiteSQL;
use ConnecteurException;
use Exception;
use Pastell\Service\Connecteur\ConnecteurCreationService;
use PastellTestCase;
use UnrecoverableException;

class ConnecteurCreationServiceTest extends PastellTestCase
{
    public function testCreateConnecteurGlobalOnEntite(): void
    {
        $this->expectException(ConnecteurException::class);
        $this->expectExceptionMessage("Il n'est pas possible de créer un connecteur global au niveau d'une entité");
        $this->createConnector('horodateur-interne', 'Horodateur interne', 1, 1);
    }

    /**
     * @throws Exception
     */
    public function testCreateFromDefinition(): void
    {
        $id_ce = $this->getObjectInstancier()->getInstance(ConnecteurCreationService::class)
            ->createFromDefinition('test', 0, self::ID_E_COL, self::ID_U_ADMIN, 'Connecteur de test');

        $connecteur_info = $this->getObjectInstancier()->getInstance(ConnecteurEntiteSQL::class)->getInfo($id_ce);
        self::assertSame('Connecteur de test', $connecteur_info['libelle']);
        self::assertSame('test', $connecteur_info['type']);
    }

    /**
     * @throws Exception
     */
    public function testCreateFromDefinitionWithoutLibelle(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Le libellé est obligatoire.');
        $this->getObjectInstancier()->getInstance(ConnecteurCreationService::class)
            ->createFromDefinition('test', 0, self::ID_E_COL, self::ID_U_ADMIN, '');
    }

    /**
     * @throws Exception
     */
    public function testCreateFromUnknownDefinition(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Aucun connecteur du type « foo »');
        $this->getObjectInstancier()->getInstance(ConnecteurCreationService::class)
            ->createFromDefinition('foo', 0, self::ID_E_COL, self::ID_U_ADMIN, 'Foo');
    }
}
