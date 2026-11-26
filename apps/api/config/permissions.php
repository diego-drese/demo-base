<?php

declare(strict_types=1);

/*
 * Permissões que não vêm de nenhuma rota nem tela (ex.: um item de menu que só leva a um site externo). As outras são
 * descobertas sozinhas pelo `permissions:sync` (ADR-010): rotas com ->permission(...) e as telas de config/screens.php.
 *
 * Formato: 'recurso.acao' => ['group' => 'Grupo', 'label' => 'O que permite'].
 */
return [
];
