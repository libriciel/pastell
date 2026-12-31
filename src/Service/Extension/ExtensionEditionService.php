<?php

declare(strict_types=1);

namespace Pastell\Service\Extension;

use ConflictException;
use Exception;
use Extensions;
use ExtensionSQL;
use NotFoundException;
use UnrecoverableException;

final class ExtensionEditionService
{
    private const NEW_EXTENSION_ID = 0;

    public function __construct(
        private readonly Extensions $extensions,
        private readonly ExtensionSQL $extensionSQL,
        private readonly ExtensionInfoService $extensionInfoService,
    ) {
    }

    /**
     * @throws ConflictException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function create(string $path): ExtensionEditionResult
    {
        return $this->save(self::NEW_EXTENSION_ID, $path);
    }

    /**
     * @throws ConflictException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function update(int $id_extension, string $path): ExtensionEditionResult
    {
        $this->checkExists($id_extension);
        return $this->save($id_extension, $path);
    }

    /**
     * @throws NotFoundException
     */
    public function delete(int $id_extension): void
    {
        $this->checkExists($id_extension);
        $this->extensionSQL->delete($id_extension);
    }

    /**
     * @throws NotFoundException
     */
    private function checkExists(int $id_extension): void
    {
        if (!$this->extensionInfoService->exists($id_extension)) {
            throw new NotFoundException("Extension #$id_extension non trouvée");
        }
    }

    /**
     * @throws ConflictException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function save(int $id_extension, string $path): ExtensionEditionResult
    {
        if (!file_exists($path)) {
            throw new UnrecoverableException("Le chemin « $path » n'existe pas sur le système de fichier");
        }
        $extension_info = $this->extensions->getInfo($id_extension, $path);
        foreach ($this->extensions->getAll() as $other_id_extension => $other_extension_info) {
            if ($other_extension_info['id'] === $extension_info['id'] && $other_id_extension !== $id_extension) {
                throw new ConflictException("L'extension #{$extension_info['id']} est déja présente");
            }
        }
        return new ExtensionEditionResult((int)$this->extensionSQL->edit($id_extension, $path), $extension_info);
    }
}
