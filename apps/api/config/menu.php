<?php

declare(strict_types=1);

/*
 * Menus dos apps (ADR-031). O menu chega pronto da API (GET /me/menu), já filtrado pelo que a pessoa pode ver. Ele é
 * montado pelo `permissions:sync` a partir de:
 * - as telas Resource (config/screens.php): icon(), menuGroup(), menuLabel(), menuOrder();
 * - o menu() de cada módulo (as telas Vue);
 * - os `items` daqui (o que não é de módulo nenhum, como o Início).
 * O super administrador troca nome, ícone, grupo, ordem e "escondido" em Plataforma → Menus; a troca fica por cima do
 * código, e o código continua atualizando o padrão.
 *
 * Endereço que começa com /plataforma vai para o menu da plataforma (ADR-027). Ícones: packages/ui/src/icons.ts.
 */
return [
    // Ícone e ordem de cada grupo, por app. Grupo que não está aqui entra com o ícone "folder" no fim.
    'groups' => [
        'web' => [
            'Geral' => ['icon' => 'home', 'order' => 10],
            'Cadastros' => ['icon' => 'folder', 'order' => 20],
            'Administração' => ['icon' => 'settings', 'order' => 80],
            'Desenvolvimento' => ['icon' => 'code', 'order' => 90],
            // Plataforma (super administrador)
            'Operação' => ['icon' => 'activity', 'order' => 10],
            'Segurança' => ['icon' => 'shield', 'order' => 20],
            'Termos e políticas' => ['icon' => 'file', 'order' => 30],
            'Menus e permissões' => ['icon' => 'menu', 'order' => 40],
        ],
        'portal' => [
            'Portal' => ['icon' => 'home', 'order' => 10],
        ],
    ],

    // Os mesmos campos do MenuEntry (em array: a configuração não guarda objetos).
    'items' => [
        ['path' => '/', 'label' => 'Início', 'group' => 'Geral', 'icon' => 'home', 'order' => 0, 'app' => 'web'],
        ['path' => '/ajuda', 'label' => 'Ajuda', 'group' => 'Geral', 'icon' => 'help', 'order' => 90, 'app' => 'web'],
        ['path' => '/', 'label' => 'Início', 'group' => 'Portal', 'icon' => 'home', 'order' => 0, 'app' => 'portal'],
        ['path' => '/ajuda', 'label' => 'Ajuda', 'group' => 'Portal', 'icon' => 'help', 'order' => 80, 'app' => 'portal'],
        ['path' => '/perfil', 'label' => 'Meu perfil', 'group' => 'Portal', 'icon' => 'user', 'order' => 90, 'app' => 'portal'],
    ],
];
