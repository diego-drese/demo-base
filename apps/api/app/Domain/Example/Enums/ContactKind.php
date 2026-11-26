<?php

declare(strict_types=1);

namespace App\Domain\Example\Enums;

/** Pessoa ou empresa: muda o documento (CPF ou CNPJ) e o nome da data (nascimento ou fundação). */
enum ContactKind: string
{
    case Person = 'person';
    case Company = 'company';

    public function label(): string
    {
        return match ($this) {
            self::Person => 'Pessoa',
            self::Company => 'Empresa',
        };
    }
}
