<?php

declare(strict_types=1);

/*
 * Central de notificações (ADR-029; base: módulo Notifications do seadv2, simplificado).
 *
 * Tipo novo = uma linha em `types` e um `app(Notifier::class)->notify('tipo', ...)` onde o fato acontece
 * (receita em docs/PADROES.md). O rótulo e o grupo aparecem em "Meu perfil → Notificações", onde cada pessoa liga e
 * desliga o e-mail e o push de cada tipo. "No sistema" (o sino) sempre recebe.
 *
 * - channels: por onde sai, se a pessoa não mudar (in_app, email, push).
 * - critical: sai na hora, mesmo fora do horário comercial (os outros esperam o horário para e-mail e push).
 * - audience: quem pode receber: 'user' (equipe), 'portal_user' (cliente do portal), 'superadmin'.
 */
return [
    'types' => [
        'security.new_device' => [
            'label' => 'Um aparelho novo entrou na sua conta',
            'group' => 'Segurança',
            'channels' => ['in_app', 'email', 'push'],
            'critical' => true,
            'audience' => ['user', 'portal_user'],
        ],
        'security.sessions_revoked' => [
            'label' => 'Suas sessões foram encerradas pelo administrador',
            'group' => 'Segurança',
            'channels' => ['in_app', 'email'],
            'critical' => true,
            'audience' => ['user', 'portal_user'],
        ],
        'platform.backup_failed' => [
            'label' => 'O backup falhou',
            'group' => 'Plataforma',
            'channels' => ['in_app', 'email', 'push'],
            'critical' => true,
            'audience' => ['superadmin'],
        ],
        'platform.queue_stopped' => [
            'label' => 'A fila parou',
            'group' => 'Plataforma',
            'channels' => ['in_app', 'email', 'push'],
            'critical' => true,
            'audience' => ['superadmin'],
        ],
        'platform.job_failed' => [
            'label' => 'Uma tarefa em segundo plano falhou',
            'group' => 'Plataforma',
            'channels' => ['in_app', 'email'],
            'critical' => false,
            'audience' => ['superadmin'],
        ],
        // Central de termos (ADR-030): quem aceitou a versão anterior fica sabendo da nova. Quem publica escolhe os canais.
        'terms.updated' => [
            'label' => 'Um termo que você aceitou mudou',
            'group' => 'Termos e políticas',
            'channels' => ['in_app', 'email', 'push'],
            'critical' => false,
            'audience' => ['user', 'portal_user'],
        ],
        'general.test' => [
            'label' => 'Notificação de teste',
            'group' => 'Geral',
            'channels' => ['in_app', 'push'],
            'critical' => true,
            'audience' => ['user', 'portal_user'],
        ],
    ],

    // Horário comercial (pergunta 8 da rodada 07): e-mail e push do que não é crítico esperam abrir. O sino é na hora.
    'business_hours' => [
        'start' => env('NOTIFICATIONS_BUSINESS_START', '08:00'),
        'end' => env('NOTIFICATIONS_BUSINESS_END', '18:00'),
        // 1 = segunda ... 7 = domingo
        'days' => array_map('intval', explode(',', (string) env('NOTIFICATIONS_BUSINESS_DAYS', '1,2,3,4,5'))),
    ],

    // As lidas saem depois de tantos dias (limpeza diária); as não lidas ficam até serem lidas.
    'retention_days' => (int) env('NOTIFICATIONS_RETENTION_DAYS', 90),

    // Tentativas de entrega por canal antes de desistir (5, 10, 15 minutos entre elas).
    'max_attempts' => 3,

    // Web Push (VAPID). Gere com `make artisan c="notifications:vapid"` e cole no .env. Sem chaves, o push fica desligado.
    'push' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:'.env('MAIL_FROM_ADDRESS', 'suporte@example.com')),
        'public_key' => env('VAPID_PUBLIC_KEY', ''),
        'private_key' => env('VAPID_PRIVATE_KEY', ''),
    ],
];
