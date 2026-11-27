<?php

declare(strict_types=1);

use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;
use Spatie\DbDumper\Compressors\GzipCompressor;

/*
 * Backup do banco e dos arquivos enviados (ADR-012/024; base: rodaro, spatie/laravel-backup).
 * - Diário (routes/console.php): limpar os antigos, gerar, conferir. Desligue com BACKUP_ENABLED=false.
 * - Vai para o disco BACKUP_DISK: "backups" (storage/app/backups) no dev; em produção, um disco fora do servidor (S3).
 * - Só falhas avisam, por e-mail para BACKUP_NOTIFICATION_EMAIL.
 * - Tela: Sistema → Backups (super administrador): listar, baixar, fazer agora. Restaurar: docs/PADROES.md.
 */
$name = env('BACKUP_NAME', str((string) env('APP_NAME', 'app'))->slug()->append('-', (string) env('APP_ENV', 'local'))->toString());

return [
    'enabled' => (bool) env('BACKUP_ENABLED', true),

    'backup' => [
        'name' => $name,

        'source' => [
            'files' => [
                // Fotos e arquivos enviados. O código vem do Git; não entra.
                'include' => [storage_path('app/private'), storage_path('app/public')],
                'exclude' => [storage_path('app/private/backups'), storage_path('app/backup-temp')],
                'follow_links' => false,
                'ignore_unreadable_directories' => false,
                'relative_path' => storage_path('app'),
            ],
            'databases' => [env('DB_CONNECTION', 'mysql')],
        ],

        'database_dump_compressor' => GzipCompressor::class,
        'database_dump_file_timestamp_format' => null,
        'database_dump_filename_base' => 'database',
        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 9,
            'filename_prefix' => '',
            'disks' => [env('BACKUP_DISK', 'backups')],
            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        // Com senha, o zip sai cifrado (AES-256). Guarde a senha fora do servidor: sem ela não há restauração.
        'password' => env('BACKUP_ARCHIVE_PASSWORD') ?: null,
        'encryption' => 'default',

        'verify_backup' => true,
        'tries' => 1,
        'retry_delay' => 0,
    ],

    'notifications' => [
        'notifications' => [
            // As falhas viram a notificação "platform.backup_failed" para os super administradores (sino, e-mail, push:
            // ADR-029), no lugar do e-mail do pacote.
            BackupHasFailedNotification::class => [],
            UnhealthyBackupWasFoundNotification::class => [],
            CleanupHasFailedNotification::class => [],
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],
        'notifiable' => Notifiable::class,
        'mail' => [
            // Vazio no .env cai no remetente padrão (o pacote recusa e-mail vazio).
            'to' => env('BACKUP_NOTIFICATION_EMAIL') ?: (env('MAIL_FROM_ADDRESS') ?: 'suporte@example.com'),
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS') ?: 'hello@example.com',
                'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Sistema')),
            ],
        ],
        'slack' => ['webhook_url' => '', 'channel' => null, 'username' => null, 'icon' => null],
        'discord' => ['webhook_url' => '', 'username' => '', 'avatar_url' => ''],
        'webhook' => ['url' => ''],
    ],

    'log_channel' => null,

    // O `backup:monitor` avisa se o último backup tem mais de 1 dia ou se o total passa do limite.
    'monitor_backups' => [
        [
            'name' => $name,
            'disks' => [env('BACKUP_DISK', 'backups')],
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => (int) env('BACKUP_MAX_STORAGE_MB', 20000),
            ],
        ],
    ],

    // Guarda todos por 7 dias, um por dia por 16 dias, um por semana por 8 semanas, um por mês por 4 meses, um por ano por 2 anos.
    'cleanup' => [
        'strategy' => DefaultStrategy::class,
        'default_strategy' => [
            'keep_all_backups_for_days' => 7,
            'keep_daily_backups_for_days' => 16,
            'keep_weekly_backups_for_weeks' => 8,
            'keep_monthly_backups_for_months' => 4,
            'keep_yearly_backups_for_years' => 2,
            'delete_oldest_backups_when_using_more_megabytes_than' => (int) env('BACKUP_MAX_STORAGE_MB', 20000),
        ],
        'tries' => 1,
        'retry_delay' => 0,
    ],
];
