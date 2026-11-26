<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use DomainException;

/** Link de acesso vencido, já usado, inexistente, ou de uma pessoa que foi desativada. */
final class InvalidAccessLink extends DomainException
{
    public function __construct()
    {
        parent::__construct('Link inválido ou vencido. Peça um novo na tela de entrar.');
    }
}
