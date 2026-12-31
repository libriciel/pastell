<?php

declare(strict_types=1);

namespace Pastell\Service\DonneesFormulaire;

final class OnChangeActionResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
    ) {
    }
}
