<?php

declare(strict_types=1);

namespace Pastell\Service\Extension;

use ConnecteurDefinitionFiles;
use Exception;
use Extensions;
use FluxDefinitionFiles;
use NotFoundException;

final class ExtensionInfoService
{
    public function __construct(
        private readonly Extensions $extensions,
        private readonly ConnecteurDefinitionFiles $connecteurDefinitionFiles,
        private readonly FluxDefinitionFiles $fluxDefinitionFiles,
    ) {
    }

    /**
     * @throws Exception
     */
    public function getAll(): array
    {
        return $this->extensions->getAll();
    }

    public function exists(int $id_extension): bool
    {
        return $this->extensions->getExtensionInfo($id_extension) !== null;
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function getInfo(int $id_extension): array
    {
        if (!$this->exists($id_extension)) {
            throw new NotFoundException("L'extension #$id_extension n'existe pas.");
        }
        return $this->extensions->getInfo($id_extension);
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function getInfoWithDescriptions(int $id_extension): array
    {
        $extension_info = $this->getInfo($id_extension);
        foreach ($extension_info['connecteur'] as $id_connecteur) {
            $extension_info['connecteur_description'][$id_connecteur] =
                $this->connecteurDefinitionFiles->getInfo($id_connecteur)['description'] ?? null;
        }
        foreach ($extension_info['flux'] as $id_flux) {
            $extension_info['flux_description'][$id_flux] =
                $this->fluxDefinitionFiles->getInfo($id_flux)['description'] ?? null;
        }
        return $extension_info;
    }
}
