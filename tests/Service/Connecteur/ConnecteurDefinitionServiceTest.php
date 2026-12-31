<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Connecteur;

use Pastell\Service\Connecteur\ConnecteurDefinitionService;
use PastellTestCase;
use UnrecoverableException;

final class ConnecteurDefinitionServiceTest extends PastellTestCase
{
    private function getConnecteurDefinitionService(): ConnecteurDefinitionService
    {
        return $this->getObjectInstancier()->getInstance(ConnecteurDefinitionService::class);
    }

    public function testExists(): void
    {
        self::assertTrue($this->getConnecteurDefinitionService()->exists('test', false));
        self::assertFalse($this->getConnecteurDefinitionService()->exists('not_existing', false));
    }

    /**
     * @throws UnrecoverableException
     */
    public function testGetType(): void
    {
        self::assertSame('test', $this->getConnecteurDefinitionService()->getType('test', false));
    }

    public function testGetTypeUnknown(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Aucun connecteur du type « not_existing »');
        $this->getConnecteurDefinitionService()->getType('not_existing', false);
    }

    /**
     * @throws UnrecoverableException
     */
    public function testGetChoiceActionName(): void
    {
        self::assertSame(
            'PastellCoreConnecteurTestExternalData',
            $this->getConnecteurDefinitionService()->getChoiceActionName(
                ['global' => 0, 'id_connecteur' => 'test'],
                'external_data'
            )
        );
    }

    public function testGetChoiceActionUnknownField(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le champ unknown n'existe pas");
        $this->getConnecteurDefinitionService()->getChoiceActionName(
            ['global' => 0, 'id_connecteur' => 'test'],
            'unknown'
        );
    }
}
