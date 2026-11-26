<?php

declare(strict_types=1);

namespace App\Domain\System;

use App\Support\Modules\Module;

/** Módulo System: a instalação em si (nome, fuso, idioma) e, no bloco 10, a operação (backups). */
final class SystemModule extends Module
{
    public function name(): string
    {
        return 'System';
    }
}
