<?php

declare(strict_types=1);

namespace App\Domain\Identity\Exceptions;

use DomainException;

/** Sempre sobra pelo menos um Administrador ativo (ADR-010): sem ele, ninguém consegue administrar a instalação. */
final class LastAdministrator extends DomainException
{
    public function __construct()
    {
        parent::__construct('É preciso ter pelo menos um Administrador ativo. Dê o perfil Administrador a outra pessoa antes.');
    }
}
