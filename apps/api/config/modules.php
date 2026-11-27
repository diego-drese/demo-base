<?php

declare(strict_types=1);

use App\Domain\Audit\AuditModule;
use App\Domain\Identity\IdentityModule;
use App\Domain\Notifications\NotificationsModule;
use App\Domain\System\SystemModule;
use App\Domain\Terms\TermsModule;
use App\Domain\Territory\TerritoryModule;

/*
 * Módulos de domínio ativos (ADR-016). Ordem = ordem de registro. O `make module n=Nome` acrescenta aqui.
 */
return [
    SystemModule::class,
    IdentityModule::class,
    AuditModule::class,
    NotificationsModule::class,
    TerritoryModule::class,
    TermsModule::class,
    'App\Domain\Example\ExampleModule', // [exemplo] (nome em texto: o make remove-example tira a linha)
];
