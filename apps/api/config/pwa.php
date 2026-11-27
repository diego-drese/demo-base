<?php

declare(strict_types=1);

/*
 * O sistema instalado como app (PWA, ADR-034). A API monta o manifesto de cada app com o nome, as cores e o ícone de
 * Administração → Aparência (GET /api/v1/brand/manifest.webmanifest?app=web|portal); o index.html de cada app aponta
 * para ele. `{produto}` vira o nome da instalação.
 *
 * - name: o nome do app no aparelho (abaixo do ícone). A equipe e o portal são dois apps separados.
 * - description: aparece na hora de instalar, em alguns navegadores.
 * - shortcuts: o menu do ícone (Android e computador), ex.: ['name' => 'Contatos', 'url' => '/cadastros/contatos'].
 *
 * O convite de instalar (InstallInvite, em @demo-base/auth) volta depois de INVITE_DAYS dias do "Agora não".
 */
return [
    'apps' => [
        'web' => [
            'name' => '{produto}',
            'description' => 'O {produto} da equipe.',
            'shortcuts' => [],
        ],
        'portal' => [
            'name' => '{produto} — Portal',
            'description' => 'O portal do cliente do {produto}.',
            'shortcuts' => [],
        ],
    ],
];
