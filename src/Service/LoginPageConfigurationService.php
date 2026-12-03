<?php

declare(strict_types=1);

namespace Pastell\Service;

use JsonException;
use UnrecoverableException;

final class LoginPageConfigurationService
{
    public function __construct(
        private readonly string $loginPageConfigurationLocation,
    ) {
    }

    public function getConfiguration(): string
    {
        if (!file_exists($this->loginPageConfigurationLocation)) {
            return '';
        }
        $raw_configuration = trim((string)file_get_contents($this->loginPageConfigurationLocation));
        try {
            return json_encode(
                json_decode($raw_configuration, true, 512, JSON_THROW_ON_ERROR),
                JSON_THROW_ON_ERROR
                | JSON_UNESCAPED_UNICODE
                | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );
        } catch (JsonException) {
            return '';
        }
    }

    /**
     * @throws UnrecoverableException
     */
    public function save(string $configuration): void
    {
        try {
            json_decode($configuration, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new UnrecoverableException("La configuration de la page de connexion n'est pas un JSON valide");
        }
        if (file_put_contents($this->loginPageConfigurationLocation, $configuration) === false) {
            throw new UnrecoverableException("Impossible d'enregistrer la configuration de la page de connexion");
        }
    }
}
