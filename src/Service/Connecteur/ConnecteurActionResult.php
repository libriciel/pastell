<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

final class ConnecteurActionResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
    ) {
    }
}
