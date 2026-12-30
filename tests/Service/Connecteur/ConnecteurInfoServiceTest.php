<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use Exception;
use Pastell\Service\Connecteur\ConnecteurInfoService;
use Pastell\Service\Entite\RootEntity;
use PastellTestCase;
use UnrecoverableException;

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

    /**
     * @throws UnrecoverableException
     */
    public function testGetInfoForEntity(): void
    {
        self::assertSame(
            'Fake iParapheur',
            $this->getConnecteurInfoService()->getInfoForEntity(self::ID_E_COL, 1)['libelle']
        );
    }

    public function testUnknownConnecteur(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Ce connecteur n'existe pas.");
        $this->getConnecteurInfoService()->getInfoForEntity(self::ID_E_COL, 999);
    }

    public function testConnecteurOfOtherEntity(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le connecteur 1 n'appartient pas à l'entité 2");
        $this->getConnecteurInfoService()->getInfoForEntity(2, 1);
    }

    /**
     * @throws Exception
     */
    public function testGetDataWithoutPassword(): void
    {
        $id_ce = (int)$this->createConnector('iParapheur', 'Connecteur i-Parapheur')['id_ce'];
        $this->configureConnector($id_ce, ['iparapheur_login' => 'admin', 'iparapheur_password' => 'secret']);

        $data = $this->getConnecteurInfoService()->getDataWithoutPassword($id_ce);
        self::assertSame('admin', $data['iparapheur_login']);
        self::assertSame('MOT DE PASSE NON RECUPERABLE', $data['iparapheur_password']);
    }

    public function testGetAll(): void
    {
        $id_ce_list = array_column($this->getConnecteurInfoService()->getAll(), 'id_ce');
        self::assertContains(1, $id_ce_list);
        self::assertContains(10, $id_ce_list);
    }

    public function testGetAllByEntity(): void
    {
        $connecteur_list = $this->getConnecteurInfoService()->getAllByEntity(self::ID_E_COL);
        self::assertNotEmpty($connecteur_list);
        foreach ($connecteur_list as $connecteur_info) {
            self::assertSame(self::ID_E_COL, (int)$connecteur_info['id_e']);
        }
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
