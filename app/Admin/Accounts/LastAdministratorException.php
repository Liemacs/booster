<?php

declare(strict_types=1);

namespace App\Admin\Accounts;

use RuntimeException;

/**
 * Schimbarea ar lăsa adminul fără niciun administrator activ: ultimul
 * nu poate fi suspendat, șters sau trecut pe alt rol.
 */
final class LastAdministratorException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('accounts.last_administrator'));
    }
}
