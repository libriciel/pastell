<?php

declare(strict_types=1);

namespace Pastell\Service\Extension;

final class ExtensionEditionResult
{
    public function __construct(
        public readonly int $id_extension,
        public readonly array $extension_info,
    ) {
    }
}
