<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use DomainException;

/** E-mail ou senha não batem, ou a pessoa está inativa. A mesma mensagem nos três casos: não revela quem existe. */
final class InvalidCredentials extends DomainException
{
    public function __construct()
    {
        parent::__construct('E-mail ou senha incorretos.');
    }
}
