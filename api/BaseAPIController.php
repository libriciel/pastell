<?php

use Pastell\File\Chunk\ChunkUploadStatus;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireChunkUploadResult;
use Pastell\Service\DonneesFormulaire\OnChangeActionResult;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Utilities\FileName;

abstract class BaseAPIController
{
    public const string RESULT_OK = 'ok';
    protected const string ONCHANGE_ERROR_LIST_KEY = 'onchange_error_list';

    private $id_u;
    private array $request = [];

    private $caller_type;


    /**
     * @var RoleUtilisateur
     * @deprecated Since 4.1.24, Use DroitService (getDroitService()) instead
     */
    private $roleUtilisateur;

    /** @var  DroitService */
    private $droitService;

    /** @var  FileUploader */
    private $fileUploader;

    private $query_args;

    private bool $hasAllDroit = false;

    public function setQueryArgs(array $query_args)
    {
        $this->query_args = $query_args;
    }

    public function getFromQueryArgs($place_number)
    {
        return $this->query_args[$place_number] ?? false;
    }

    public function setAllDroit(bool $hasAllDroit = false): void
    {
        $this->hasAllDroit = $hasAllDroit;
    }

    protected function hasAllDroit(): bool
    {
        return $this->hasAllDroit;
    }

    public function setCallerType($caller_type)
    {
        $this->caller_type = $caller_type;
    }

    public function getCallerType()
    {
        return $this->caller_type;
    }

    public function setFileUploader(FileUploader $fileUploader)
    {
        $this->fileUploader = $fileUploader;
    }

    public function getFileUploader()
    {
        return $this->fileUploader;
    }

    /** @deprecated Since 4.1.24, Use setDroitService() instead */
    public function setRoleUtilisateur(RoleUtilisateur $roleUtilisateur)
    {
        $this->roleUtilisateur = $roleUtilisateur;
    }

    /** @deprecated Since 4.1.24, Use getDroitService() instead */
    public function getRoleUtilisateur()
    {
        return $this->roleUtilisateur;
    }

    /**
     * @param DroitService $droitService
     */
    public function setDroitService(DroitService $droitService): void
    {
        $this->droitService = $droitService;
    }

    /**
     * @return DroitService
     */
    public function getDroitService(): DroitService
    {
        return $this->droitService;
    }

    public function setUtilisateurId($id_u)
    {
        $this->id_u = $id_u;
    }

    public function getUtilisateurId()
    {
        return $this->id_u;
    }

    public function setRequestInfo(array $request)
    {
        $this->request = $request;
    }

    public function getFromRequest($key, $default = false)
    {
        if (! isset($this->request[$key])) {
            return $default;
        }
        return $this->request[$key];
    }

    /**
     * @throws BadRequestException
     */
    protected function getIntFromQueryArgs(int $place_number): int
    {
        $query_arg = (string)$this->getFromQueryArgs($place_number);
        if ($query_arg === '') {
            return 0;
        }
        if (!\ctype_digit($query_arg)) {
            throw new BadRequestException("La valeur « $query_arg » doit être un nombre entier");
        }
        return (int)$query_arg;
    }

    /**
     * @throws BadRequestException
     */
    protected function getStringFromRequest(string $key): string
    {
        $request_value = $this->getFromRequest($key, '');
        if (!\is_scalar($request_value)) {
            throw new BadRequestException("Le paramètre $key doit être une chaîne de caractères");
        }
        return (string)$request_value;
    }

    /**
     * @throws BadRequestException
     */
    protected function getArrayFromRequest(string $key): array
    {
        $request_value = $this->getFromRequest($key, []);
        if (!\is_array($request_value)) {
            throw new BadRequestException("Le paramètre $key doit être un tableau");
        }
        return $request_value;
    }

    /**
     * @throws BadRequestException
     */
    protected function getChunkUploadResponse(
        DonneesFormulaireChunkUploadResult $donneesFormulaireChunkUploadResult,
    ): array {
        $chunkUploadStatus = $donneesFormulaireChunkUploadResult->chunkUploadStatus;
        if ($chunkUploadStatus === ChunkUploadStatus::CHUNK_INVALID) {
            throw new BadRequestException('Morceau de fichier invalide');
        }
        if ($chunkUploadStatus === ChunkUploadStatus::FILE_COMPLETE) {
            header_wrapper('HTTP/1.1 201 Created');
            return [
                'result' => 'success',
                'message' => 'File uploaded',
                self::ONCHANGE_ERROR_LIST_KEY => $this->getOnChangeErrorList(
                    $donneesFormulaireChunkUploadResult->on_change_action_result_list
                ),
            ];
        }
        header_wrapper('HTTP/1.1 200 Ok');
        return ['result' => 'success', 'message' => 'Chunk uploaded'];
    }

    /**
     * @param OnChangeActionResult[] $on_change_action_result_list
     */
    protected function getOnChangeErrorList(array $on_change_action_result_list): array
    {
        $onchange_error_list = [];
        foreach ($on_change_action_result_list as $onChangeActionResult) {
            if (!$onChangeActionResult->success) {
                $onchange_error_list[] = $onChangeActionResult->message;
            }
        }
        return $onchange_error_list;
    }

    /**
     * @throws BadRequestException
     * @throws JsonException
     * @todo v6: refuse a file name containing a path instead of truncating it.
     */
    protected function getFileNameFromRequest(): ?string
    {
        $file_name = $this->getFromRequest('file_name', null);
        if ($file_name === null || $file_name === '') {
            return $file_name;
        }
        if (!\is_string($file_name)) {
            throw new BadRequestException('Le paramètre file_name doit être une chaîne de caractères');
        }
        $base_name = FileName::getBaseName($file_name);
        if (!FileName::isPlainName($base_name)) {
            throw new BadRequestException(
                'Le paramètre file_name doit être un nom de fichier : '
                . \json_encode(
                    $file_name,
                    JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                )
            );
        }
        return $base_name;
    }

    public function getRequest()
    {
        return $this->request;
    }

    /**
     * @deprecated 4.1.21 Use checkDroitFor() instead
     * @throws ForbiddenException
     */
    protected function checkDroit($id_e, string $droit): void
    {
        if (!(($this->hasAllDroit) || $this->getDroitService()->hasDroit($this->id_u, $droit, $id_e))) {
            throw new ForbiddenException("Acces interdit id_e=$id_e, droit=$droit,id_u={$this->id_u}");
        }
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    protected function checkDroitFor($id_e, string $droit_id, DroitType $droit_type): bool
    {
        if ($this->hasAllDroit) {
            return true;
        }
        if (! $this->getDroitService()->hasDroitFor($this->id_u, (int) $id_e, $droit_id, $droit_type)) {
            $droit = DroitService::getDroitFor($droit_id, $droit_type);
            throw new ForbiddenException("Acces interdit id_e=$id_e, droit=$droit,id_u={$this->id_u}");
        }
        return true;
    }

    /**
     * @deprecated 4.1.21 Use checkOneDroitFor() instead
     * @throws ForbiddenException
     */
    protected function checkOneDroit(string $droit): void
    {
        if (!(($this->hasAllDroit) || $this->getDroitService()->hasOneDroit($this->id_u, $droit))) {
            throw new ForbiddenException("Vous devez avoir le droit $droit pour accéder à la ressource.");
        }
    }

    /**
     * @deprecated 4.1.21 Use hasOneDroitFor() instead
     */
    public function hasOneDroit($droit)
    {
        if ($this->hasAllDroit) {
            return true;
        }
        return $this->getDroitService()->hasOneDroit($this->getUtilisateurId(), $droit);
    }

    /**
     * @throws ForbiddenException
     */
    protected function checkOneDroitFor(string $droit_id, DroitType $droit_type): bool
    {
        if (!$this->hasOneDroitFor($droit_id, $droit_type)) {
            $droit = DroitService::getDroitFor($droit_id, $droit_type);
            throw new ForbiddenException("Vous devez avoir le droit $droit pour accéder à la ressource.");
        }
        return true;
    }

    public function hasOneDroitFor(string $droit_id, DroitType $droit_type): bool
    {
        if ($this->hasAllDroit) {
            return true;
        }
        return $this->getDroitService()->hasOneDroitFor($this->getUtilisateurId(), $droit_id, $droit_type);
    }
}
