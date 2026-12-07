<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Entite\RootEntity;
use PastellTestCase;

final class ConnecteurInfoServiceTest extends PastellTestCase
{
    private function getConnecteurInfoService(): ConnecteurInfoService
    {
        return $this->getObjectInstancier()->getInstance(ConnecteurInfoService::class);
    }

    public function testGetInfo(): void
    {
        self::assertSame('Fake iParapheur', $this->getConnecteurInfoService()->getInfo(1)['libelle']);
        self::assertNull($this->getConnecteurInfoService()->getInfo(999));
    }

    public function testGetByEntity(): void
    {
        $id_ce = (int)$this->createConnector('help-url', "URL d'aide", RootEntity::ID_E)['id_ce'];

        $global_list = $this->getConnecteurInfoService()->getGlobalByEntity(RootEntity::ID_E);
        self::assertContains($id_ce, array_map('intval', array_column($global_list, 'id_ce')));
        $local_list = $this->getConnecteurInfoService()->getLocalByEntity(self::ID_E_COL);
        self::assertContains(1, array_map('intval', array_column($local_list, 'id_ce')));
    }

    public function testAllByConnecteurId(): void
    {
        $connecteur_list = $this->getConnecteurInfoService()->getAllByConnecteurId('fakeIparapheur');
        self::assertContains(1, array_map('intval', array_column($connecteur_list, 'id_ce')));
    }

    public function testGetFluxUsage(): void
    {
        $id_ce = (int)$this->createConnector('test', 'Connecteur de test')['id_ce'];
        self::assertSame([], $this->getConnecteurInfoService()->getFluxUsage($id_ce));

        $this->associateFluxWithConnector($id_ce, 'test', 'test');
        self::assertCount(1, $this->getConnecteurInfoService()->getFluxUsage($id_ce));
    }
}
