<?php

use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Extension\ExtensionEditionService;
use Pastell\Service\Extension\ExtensionInfoService;

class ExtensionAPIController extends BaseAPIController
{
    public function __construct(
        private readonly ExtensionInfoService $extensionInfoService,
        private readonly ExtensionEditionService $extensionEditionService,
    ) {
    }

    /**
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws Exception
     */
    public function get(): array
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::LECTURE);
        $id_extension = $this->getIntFromQueryArgs(0);
        if ($id_extension) {
            return $this->formatExtensionInfo($this->extensionInfoService->getInfo($id_extension));
        }
        return ['result' => array_map($this->formatExtensionInfo(...), $this->extensionInfoService->getAll())];
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function post(): array
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);
        $extensionEditionResult = $this->extensionEditionService->create($this->getStringFromRequest('path'));
        return [
            'id_extension' => (string)$extensionEditionResult->id_extension,
            'detail' => $this->formatExtensionInfo($extensionEditionResult->extension_info),
        ];
    }

    /**
     * @return array
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function patch()
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);
        $id_extension = $this->getIntFromQueryArgs(0);
        $path = $this->getStringFromRequest('path');
        try {
            $extensionEditionResult = $this->extensionEditionService->update($id_extension, $path);
        } catch (ConflictException $e) {
            throw new UnrecoverableException($e->getMessage(), 0, $e);
        }
        return [
            'id_extension' => (string)$extensionEditionResult->id_extension,
            'detail' => $this->formatExtensionInfo($extensionEditionResult->extension_info),
        ];
    }

    /**
     * @return mixed
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function delete()
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);
        $this->extensionEditionService->delete($this->getIntFromQueryArgs(0));
        return ['result' => self::RESULT_OK];
    }

    /**
     * @return mixed
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function compatV1Edition()
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $id_extension = $this->getFromRequest('id_extension');
        $path = $this->getStringFromRequest('path');

        if ($id_extension && !$this->extensionInfoService->exists((int)$id_extension)) {
            throw new UnrecoverableException("L'extension #{$id_extension} est introuvable");
        }
        try {
            $extensionEditionResult = $id_extension
                ? $this->extensionEditionService->update((int)$id_extension, $path)
                : $this->extensionEditionService->create($path);
        } catch (ConflictException $e) {
            throw new UnrecoverableException($e->getMessage(), 0, $e);
        }

        $extension_info = $extensionEditionResult->extension_info;
        $extension_info['id_e'] = $id_extension;
        return ['detail_extension' => $extension_info, 'result' => self::RESULT_OK];
    }

    private function formatExtensionInfo(array $extension_info): array
    {
        $extension_info['id_e'] = (string)$extension_info['id_e'];
        return $extension_info;
    }
}
