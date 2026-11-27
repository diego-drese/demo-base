<?php

declare(strict_types=1);

/*
 * Central de termos e políticas (ADR-030).
 *
 * `fronts`: os apps que usam a API. Cada documento vale para um deles ou para "Todos". Ajuste esta lista no seu
 * projeto: a chave é o que o app manda no cabeçalho X-Front (setFront() do @demo-base/api-client); `account` é o tipo de
 * conta que entra nele (Accounts::TYPES). Dois apps podem ter o mesmo tipo de conta. Exemplo com um app do Windows:
 *
 *   'equipe'          => ['label' => 'Equipe', 'account' => 'user'],
 *   'portal'          => ['label' => 'Portal', 'account' => 'portal_user'],
 *   'cliente-web'     => ['label' => 'Cliente web', 'account' => 'customer'],
 *   'cliente-windows' => ['label' => 'Cliente Windows', 'account' => 'customer'],
 *
 * Mudou a lista? `make terms-seed` cria os rascunhos que faltam para o front novo.
 */
return [
    'fronts' => [
        'equipe' => ['label' => 'Equipe', 'account' => 'user'],
        'portal' => ['label' => 'Portal', 'account' => 'portal_user'],
    ],

    // O valor de "vale para todos os fronts".
    'all' => ['key' => 'todos', 'label' => 'Todos'],

    /*
     * Rascunhos que o `make terms-seed` cria (base: os modelos do prospek), em resources/terms/:
     * - per_front: um documento para cada front (o arquivo `<arquivo>-<front>.md`, se existir; senão o do tipo de conta,
     *   `<arquivo>-<account>.md`; senão `<arquivo>.md`);
     * - all: um documento só, para "Todos".
     * Nada é publicado: o texto é um modelo para o jurídico revisar.
     */
    'seed' => [
        'per_front' => [
            ['slug' => 'termos-de-uso', 'name' => 'Termos de uso', 'file' => 'termos-de-uso', 'mandatory' => true],
        ],
        'all' => [
            ['slug' => 'politica-de-privacidade', 'name' => 'Política de privacidade', 'file' => 'politica-de-privacidade', 'mandatory' => true],
        ],
    ],
];
