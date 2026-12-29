<?php

use Pastell\Service\Connecteur\Frequence\ConnecteurFrequenceData;
use Pastell\Service\Connecteur\Frequence\ConnecteurFrequenceService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\RootEntity;

class FrequenceConnecteurAPIController extends BaseAPIController
{
    public function __construct(
        private readonly ConnecteurFrequenceService $connecteurFrequenceService,
    ) {
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function get(): array
    {
        $id_cf = $this->getFromQueryArgs(0);

        if ($id_cf) {
            return $this->getFrequencyDetail((int)$id_cf);
        }

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::LECTURE);

        return \array_map($this->formatFrequency(...), $this->connecteurFrequenceService->getInfoList());
    }

    /**
     * @deprecated 4.1.27 Use get() instead
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function detail($id_cf): array
    {
        return $this->getFrequencyDetail((int)$id_cf);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function post(): array
    {
        $frequency_info = (new Recuperateur($this->getRequest()))->getAll();

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $id_cf = $this->connecteurFrequenceService->save(ConnecteurFrequenceData::fromArray($frequency_info));
        return $this->getFrequencyDetail($id_cf);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function patch(): array
    {
        $id_cf = $this->getFromQueryArgs(0);
        $frequency_info = (new Recuperateur($this->getRequest()))->getAll();

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $this->connecteurFrequenceService->save(
            ConnecteurFrequenceData::fromArray(['id_cf' => $id_cf] + $frequency_info)
        );
        return $this->getFrequencyDetail((int)$id_cf);
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function delete(): array
    {
        $id_cf = (int)$this->getFromQueryArgs(0);

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $this->connecteurFrequenceService->delete($id_cf);
        return ['result' => self::RESULT_OK];
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getFrequencyDetail(int $id_cf): array
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::LECTURE);

        $frequency_info = $this->connecteurFrequenceService->getInfo($id_cf);
        if ($frequency_info === null) {
            throw new NotFoundException("Cette fréquence de connecteur n'existe pas");
        }
        return $this->formatFrequency($frequency_info);
    }

    private function formatFrequency(array $frequency_info): array
    {
        $frequency_info['id_cf'] = (string)$frequency_info['id_cf'];
        $frequency_info['id_ce'] = (string)$frequency_info['id_ce'];
        return $frequency_info;
    }
}
