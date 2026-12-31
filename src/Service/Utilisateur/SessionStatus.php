<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

enum SessionStatus
{
    case VALID;
    case INVALIDATED;
    case DISABLED;
}
