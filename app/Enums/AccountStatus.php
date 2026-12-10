<?php

declare(strict_types=1);

namespace App\Enums;

/** Un cont suspendat nu se poate autentifica și este scos din sesiune la următoarea cerere. */
enum AccountStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
