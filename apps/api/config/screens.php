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
use App\Http\Panel\Resources\Platform\MenusScreen;
use App\Http\Panel\Resources\Platform\PermissionsScreen;
use App\Http\Panel\Resources\Terms\TermAcceptancesScreen;
use App\Http\Panel\Resources\Terms\TermsScreen;

return [
    'resources' => [
        UsersScreen::class,
        RolesScreen::class,
        PortalUsersScreen::class,
        // Exemplo (ADR-026): nome em texto para o make remove-example tirar a linha inteira.
        'App\Http\Panel\Resources\Example\ContactsScreen', // [exemplo]
        AuditScreen::class,
        TermsScreen::class,
        TermAcceptancesScreen::class,
        MenusScreen::class,
        PermissionsScreen::class,
    ],

    'options' => [
        UsersOptions::class,
        StatesOptions::class,
        CitiesOptions::class,
    ],
];
