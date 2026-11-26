<?php

declare(strict_types=1);

use App\Domain\Audit\AuditModule;
use App\Domain\Identity\IdentityModule;
use App\Domain\System\SystemModule;

/*
 * Módulos de domínio ativos (ADR-016). Ordem = ordem de registro. O `make module n=Nome` acrescenta aqui.
 */
return [
    SystemModule::class,
    IdentityModule::class,
    AuditModule::class,
];
