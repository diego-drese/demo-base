<?php

declare(strict_types=1);

/*
 * O cache da aplicação (ADR-035): o que é lido muitas vezes e quase nunca muda. Fica SEMPRE no Redis (nunca em arquivo
 * ou no banco). Cada grupo se limpa sozinho quando o dado muda (o model ou a Action avisa) e o super administrador
 * pode limpar na mão em Plataforma → Cache.
 *
 * - label/description: o que a tela de Cache mostra;
 * - ttl: segundos que um valor vive no máximo. Mesmo o que "nunca muda" tem um limite (1 dia), para nada ficar velho
 *   para sempre se alguém mudar o banco por fora.
 *
 * Grupo novo: uma entrada aqui e `AppCache::remember('grupo', 'chave', fn () => ...)` no código, com o `forget` onde o
 * dado muda (receita "Pôr um dado no cache", docs/PADROES.md).
 */
return [
    'groups' => [
        'perfis' => [
            'label' => 'Perfis',
            'description' => 'As permissões de cada perfil, conferidas a cada requisição, e a lista de perfis dos formulários.',
            'ttl' => 86400,
        ],
        'menu' => [
            'label' => 'Menus',
            'description' => 'O menu de cada app para cada perfil (GET /me/menu).',
            'ttl' => 86400,
        ],
        'permissoes' => [
            'label' => 'Catálogo de permissões',
            'description' => 'As permissões com nome e grupo, como aparecem na tela de Perfis.',
            'ttl' => 86400,
        ],
        'aparencia' => [
            'label' => 'Aparência',
            'description' => 'Nome, cores, logo e ícone da instalação (telas, e-mails e o app instalado).',
            'ttl' => 86400,
        ],
        'termos' => [
            'label' => 'Termos em vigor',
            'description' => 'Os documentos publicados de cada front, conferidos a cada requisição de quem está logado.',
            'ttl' => 86400,
        ],
        'ajuda' => [
            'label' => 'Ajuda',
            'description' => 'Os textos da ajuda já convertidos de Markdown. Um texto alterado no código entra sozinho.',
            'ttl' => 86400,
        ],
        'territorio' => [
            'label' => 'Estados e cidades',
            'description' => 'As listas do IBGE dos campos de estado e cidade.',
            'ttl' => 86400,
        ],
        'notificacoes' => [
            'label' => 'Sino',
            'description' => 'Quantas notificações cada pessoa ainda não leu (o sino pergunta a cada 30 s).',
            'ttl' => 300,
        ],
        'paineis' => [
            'label' => 'Painéis',
            'description' => 'Os números dos painéis (ex.: o painel de contatos). Valem por até 1 minuto.',
            'ttl' => 60,
        ],
        'modulos' => [
            'label' => 'Módulos',
            'description' => 'Quais módulos estão ligados (Plataforma → Módulos), conferido a cada requisição.',
            'ttl' => 86400,
        ],
    ],
];
