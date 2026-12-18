<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

enum PasswordInvalidationStatus
{
    case INVALIDATED;
    case NOT_FOUND;
}
