<?php

declare(strict_types=1);

namespace Pastell\Service\Menu;

use ConnecteurFactory;

final class HelpUrlService
{
    private const CONNECTOR_TYPE = 'help-url';

    public function __construct(
        private readonly ConnecteurFactory $connecteurFactory,
    ) {
    }

    public function getHelpUrl(): string
    {
        $donneesFormulaire = $this->connecteurFactory->getGlobalConnecteurConfig(self::CONNECTOR_TYPE);
        if ($donneesFormulaire === false) {
            return '';
        }
        return (string)$donneesFormulaire->get('help_url');
    }
}
