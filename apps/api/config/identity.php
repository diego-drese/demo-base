<?php

declare(strict_types=1);

/*
 * Módulo Identity (ADR-008, ADR-016).
 */
return [
    'password' => [
        'min_length' => (int) env('PASSWORD_MIN_LENGTH', 8),
        // Recusa senha que já vazou (haveibeenpwned). Ligado em produção; desligado nos testes (consulta a internet).
        'uncompromised' => (bool) env('PASSWORD_UNCOMPROMISED', env('APP_ENV') === 'production'),
    ],

    // Validade do link de acesso (primeiro acesso, esqueci a senha, entrar sem senha), em minutos.
    'access_link_minutes' => (int) env('ACCESS_LINK_MINUTES', 15),

    // Validade do link criado pelo `make admin-create` (a pessoa pode demorar a abrir o e-mail).
    'first_admin_link_minutes' => 60 * 24,

    // Quanto dura a sessão de um aparelho, em dias (bloco 7). O SESSION_LIFETIME do Laravel precisa ser pelo menos isso.
    'session_days' => (int) env('SESSION_DAYS', 30),

    // Disco da foto das pessoas (ADR-005): local no dev, S3 em produção.
    'avatars_disk' => env('AVATARS_DISK', 'local'),

    // Tentativas de login por minuto, por e-mail + IP.
    'login_attempts_per_minute' => 5,
];
