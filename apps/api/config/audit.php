<?php

declare(strict_types=1);

/*
 * Auditoria (ADR-022). Os rótulos são o que a tela mostra: ação nova, tipo novo ou campo novo, uma linha aqui.
 * O que não estiver aqui aparece pelo nome técnico ("contact.updated", "phone").
 */
return [
    // Por quantos dias os eventos ficam guardados (o `model:prune` diário apaga os mais antigos).
    'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 365),

    // Tipos de registro: o alias do morphMap ou a tabela no singular.
    'types' => [
        'user' => 'Usuário',
        'role' => 'Perfil',
        'portal_user' => 'Cliente do portal',
        'contact' => 'Contato', // [exemplo]
        'term_document' => 'Termo ou política',
        'term_version' => 'Versão de termo',
    ],

    // O que aconteceu com o registro (Audited): "<tipo>.<evento>".
    'events' => [
        'created' => 'criação',
        'updated' => 'alteração',
        'deleted' => 'exclusão',
        'removed' => 'remoção',
        'restored' => 'restauração',
    ],

    // Ações com sentido próprio (AuditLogger::record).
    'actions' => [
        'auth.login' => 'Entrou',
        'auth.login_failed' => 'Tentativa de entrar recusada',
        'auth.logout' => 'Saiu',
        'auth.password_changed' => 'Trocou a senha',
        'auth.mfa_enabled' => 'Ligou a verificação em duas etapas',
        'auth.mfa_disabled' => 'Desligou a verificação em duas etapas',
        'auth.mfa_reset' => 'Zerou a verificação em duas etapas',
        'auth.mfa_recovery_used' => 'Usou um código de recuperação',
        'auth.session_ended' => 'Sessão encerrada',
        'auth.sessions_ended' => 'Sessões encerradas',
        'auth.not_me' => '"Não fui eu" num aparelho novo',
        'auth.google_linked' => 'Ligou a conta do Google',
        'resource.exported' => 'Exportou uma lista',
        'system.backup_requested' => 'Pediu um backup',
        'system.backup_downloaded' => 'Baixou um backup',
        'system.cache_cleared' => 'Limpou o cache',
        'system.module_enabled' => 'Ligou um módulo',
        'system.module_disabled' => 'Desligou um módulo',
        'system.appearance_saved' => 'Alterou a aparência',
        'system.brand_file_saved' => 'Enviou a logo ou o ícone',
        'system.brand_file_removed' => 'Tirou a logo ou o ícone',
    ],

    // Nomes dos campos no antes → depois.
    'fields' => [
        'name' => 'Nome',
        'email' => 'E-mail',
        'phone' => 'Telefone',
        // [exemplo:inicio]
        'kind' => 'Tipo',
        'document' => 'CPF/CNPJ',
        'postal_code' => 'CEP',
        'street' => 'Rua',
        'district' => 'Bairro',
        'state_id' => 'Estado',
        'city_id' => 'Cidade',
        'tags' => 'Etiquetas',
        'credit_limit_cents' => 'Limite de crédito (centavos)',
        'notes' => 'Observações',
        'born_on' => 'Nascimento/fundação',
        // [exemplo:fim]
        'active' => 'Ativo',
        'role_id' => 'Perfil',
        'home_path' => 'Página inicial',
        'is_superadmin' => 'Super administrador',
        'avatar_updated_at' => 'Foto',
        'key' => 'Chave',
        'is_system' => 'Do sistema',
        'requires_mfa' => 'Exige verificação em duas etapas',
        'permissions' => 'Permissões',
        'reason' => 'Motivo',
        'count' => 'Quantidade',
        'device' => 'Aparelho',
        'new_device' => 'Aparelho novo',
        'method' => 'Forma de entrar',
        // Termos e políticas (ADR-030)
        'slug' => 'Endereço público',
        'audience' => 'Vale para',
        'mandatory' => 'Aceite obrigatório',
        'description' => 'Descrição',
        'summary' => 'O que mudou',
        'number' => 'Versão',
        'published_at' => 'Publicada em',
        'published_by_id' => 'Publicada por (nº)',
        'published_by_name' => 'Publicada por',
        'notify_channels' => 'Avisar também por',
        'document_id' => 'Documento (nº)',
        'resource' => 'Tela',
        'format' => 'Formato',
        'filters' => 'Filtros',
        'ip' => 'IP',
        'remaining' => 'Códigos restantes',
        'disk' => 'Disco',
        'file' => 'Arquivo',
    ],

    // Valores com nome (motivo de sessão encerrada, forma de entrar).
    'values' => [
        'logout' => 'saiu',
        'admin' => 'pelo administrador',
        'self' => 'pela própria pessoa',
        'password_changed' => 'troca de senha',
        'deactivated' => 'desativação',
        'not_me' => '"não fui eu"',
        'mfa_reset' => 'verificação zerada',
        'password' => 'senha',
        'link' => 'link por e-mail',
        'google' => 'Google',
    ],
];
