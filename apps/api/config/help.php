<?php

declare(strict_types=1);

/*
 * A ajuda dentro do sistema (ADR-032; base: travacerca/rodaro). Os textos são Markdown em resources/manual/<app>/:
 * - telas/<chave>.md: a ajuda curta de cada tela (o "?" ao lado do título): para que serve e como usar. A chave é a do
 *   Resource (ex.: "usuarios") ou o `meta.help` da rota no app (ex.: "inicio");
 * - <página>.md: o manual (Ajuda, em /ajuda), na ordem de `pages`.
 * `{produto}` no texto vira o nome da instalação. Links do sistema (/administracao/perfis) abrem dentro do app.
 * O teste HelpTest barra tela sem ajuda: tela nova = um .md em telas/.
 */
return [
    'pages' => [
        'web' => [
            'inicio' => 'Como o sistema funciona',
            'primeiros-passos' => 'Primeiros passos',
            'perfis-e-permissoes' => 'Perfis e permissões',
            'notificacoes' => 'Notificações e push',
            'instalar-o-app' => 'Instalar como app',
            'plataforma' => 'Área da plataforma',
        ],
        'portal' => [
            'inicio' => 'Como usar o portal',
            'instalar-o-app' => 'Instalar como app',
        ],
    ],

    // Telas que não são Resource (as Resource usam a chave delas). As mesmas do `meta.help` das rotas do app.
    'screens' => [
        'web' => [
            'inicio', 'perfil', 'notificacoes', 'aparencia', 'saude', 'backups', 'cache', 'modulos',
            'painel-de-contatos', // [exemplo]
        ],
        'portal' => ['inicio', 'perfil', 'notificacoes'],
    ],

    // De que módulo é cada página do manual e cada tela Vue (ADR-037): com o módulo desligado em Plataforma → Módulos, o
    // texto some. A ajuda das telas Resource segue o módulo da tela sozinha. Vale para os dois apps.
    'modules' => [
        'notificacoes' => 'Notifications',
        'painel-de-contatos' => 'Example', // [exemplo]
    ],
];
