<?php

declare(strict_types=1);

/*
 * Telas de lista/cadastro (Resources) e fontes de opções do select2 (ADR-011/015).
 * Tela nova: a classe em app/Http/Panel/Resources/<Modulo>/ e uma linha aqui. Receita: docs/PADROES.md.
 */
use App\Http\Options\CitiesOptions;
use App\Http\Options\StatesOptions;
use App\Http\Options\UsersOptions;
use App\Http\Panel\Resources\Audit\AuditScreen;
use App\Http\Panel\Resources\Identity\PortalUsersScreen;
use App\Http\Panel\Resources\Identity\RolesScreen;
use App\Http\Panel\Resources\Identity\UsersScreen;

return [
    'resources' => [
        UsersScreen::class,
        RolesScreen::class,
        PortalUsersScreen::class,
        AuditScreen::class,
    ],

    'options' => [
        UsersOptions::class,
        StatesOptions::class,
        CitiesOptions::class,
    ],
];
