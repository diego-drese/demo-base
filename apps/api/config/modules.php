<?php

declare(strict_types=1);

use App\Domain\Audit\AuditModule;
use App\Domain\Identity\IdentityModule;
use App\Domain\System\SystemModule;
use App\Domain\Territory\TerritoryModule;

/*
 * Módulos de domínio ativos (ADR-016). Ordem = ordem de registro. O `make module n=Nome` acrescenta aqui.
 */
return [
    SystemModule::class,
    IdentityModule::class,
    AuditModule::class,
    TerritoryModule::class,
    'App\Domain\Example\ExampleModule', // [exemplo] (nome em texto: o make remove-example tira a linha)
];
