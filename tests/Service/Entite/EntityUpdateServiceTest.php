<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Entite;

use EntiteSQL;
use Pastell\Service\Journal\JournalEntryService;
use Pastell\Service\Entite\EntityUpdateService;
use Pastell\Service\Entite\EntityHierarchyService;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\EntityType;
use Pastell\Validator\EntityValidator;
use PastellTestCase;
use UnrecoverableException;

class EntityUpdateServiceTest extends PastellTestCase
{
    private function entityUpdateService(): EntityUpdateService
    {
        return new EntityUpdateService(
            $this->getObjectInstancier()->getInstance(EntiteSQL::class),
            $this->getObjectInstancier()->getInstance(JournalEntryService::class),
            $this->getObjectInstancier()->getInstance(EntityValidator::class),
            $this->getObjectInstancier()->getInstance(EntityHierarchyService::class),
        );
    }

    /**
     * @throws UnrecoverableException
     */
    public function testUpdate(): void
    {
        $newName = 'New name';
        $this->entityUpdateService()->update(self::ID_E_COL, $newName, '');

        static::assertSame(
            $newName,
            $this->getObjectInstancier()->getInstance(EntityInfoService::class)->getDenomination(self::ID_E_COL)
        );
    }

    public function testSetActive(): void
    {
        $this->entityUpdateService()->setActive(self::ID_E_SERVICE, false);
        self::assertFalse($this->getObjectInstancier()->getInstance(EntityInfoService::class)->isActive(self::ID_E_SERVICE));
        $this->entityUpdateService()->setActive(self::ID_E_SERVICE, true);
        self::assertTrue($this->getObjectInstancier()->getInstance(EntityInfoService::class)->isActive(self::ID_E_SERVICE));
    }

    /**
     * @throws UnrecoverableException
     */
    public function testPatchKeepsMissingValues(): void
    {
        $this->entityUpdateService()->patch($this->getServiceInfo(), ['siren' => '677203002']);

        $entity_info = $this->getObjectInstancier()->getInstance(EntityInfoService::class)->getInfo(self::ID_E_SERVICE);
        self::assertSame('677203002', $entity_info['siren']);
        self::assertSame(self::ID_E_COL, (int)$entity_info['entite_mere']);
        self::assertSame(EntityType::COLLECTIVITE->value, $entity_info['type']);
    }

    /**
     * @throws UnrecoverableException
     */
    public function testPatchKeepsEmptyParent(): void
    {
        $this->entityUpdateService()->patch(
            $this->getServiceInfo(),
            ['denomination' => 'Service', 'entite_mere' => 0]
        );

        $entity_info = $this->getObjectInstancier()->getInstance(EntityInfoService::class)->getInfo(self::ID_E_SERVICE);
        self::assertSame('Service', $entity_info['denomination']);
        self::assertSame(self::ID_E_COL, (int)$entity_info['entite_mere']);
    }

    public function testGetParentAfterPatch(): void
    {
        $entityUpdateService = $this->entityUpdateService();
        $service_info = $this->getServiceInfo();
        self::assertSame(self::ID_E_COL, $entityUpdateService->getParentAfterPatch($service_info, []));
        self::assertSame(
            self::ID_E_COL,
            $entityUpdateService->getParentAfterPatch($service_info, ['entite_mere' => '0'])
        );
        self::assertSame(42, $entityUpdateService->getParentAfterPatch($service_info, ['entite_mere' => '42']));
    }

    private function getServiceInfo(): array
    {
        return $this->getObjectInstancier()->getInstance(EntityInfoService::class)->getInfo(self::ID_E_SERVICE);
    }
}
