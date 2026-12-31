<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Agent;

use AgentSQL;
use Pastell\Service\Agent\AgentListService;
use Pastell\Service\Entite\RootEntity;
use PastellTestCase;

final class AgentListServiceTest extends PastellTestCase
{
    private const SIREN_COL = '000000000';
    private const SIREN_OTHER = '111111118';

    protected function setUp(): void
    {
        parent::setUp();
        $agentSQL = $this->getObjectInstancier()->getInstance(AgentSQL::class);
        $agentSQL->replace($this->getAgentData('007', 'Bond', self::SIREN_COL));
        $agentSQL->replace($this->getAgentData('008', 'Smith', self::SIREN_COL));
        $agentSQL->replace($this->getAgentData('009', 'Bond', self::SIREN_OTHER));
    }

    private function getAgentData(string $matricule, string $name, string $siren): array
    {
        return [
            $matricule, 'M.', $name, $name, 'James', 'XYZ', 'Agent secret', 'UK', 'Royaume-Uni',
            $siren, '2', 'Libelle', '42', '43',
        ];
    }

    private function getAgentListService(): AgentListService
    {
        return $this->getObjectInstancier()->getInstance(AgentListService::class);
    }

    public function testCountForEntity(): void
    {
        self::assertSame(2, $this->getAgentListService()->count(self::ID_E_COL, ''));
        self::assertSame(1, $this->getAgentListService()->count(self::ID_E_COL, 'Smith'));
    }

    public function testCountForRoot(): void
    {
        self::assertSame(1, $this->getAgentListService()->count(RootEntity::ID_E, 'Smith'));
    }

    public function testGetListForEntity(): void
    {
        $agent_list = $this->getAgentListService()->getList(self::ID_E_COL, 'Bond', 0);
        self::assertCount(1, $agent_list);
        self::assertSame('007', $agent_list[0]['matricule']);
    }

    public function testGetListForRoot(): void
    {
        $agent_list = $this->getAgentListService()->getList(RootEntity::ID_E, '', 0);
        self::assertEqualsCanonicalizing(['007', '008', '009'], array_column($agent_list, 'matricule'));
    }
}
