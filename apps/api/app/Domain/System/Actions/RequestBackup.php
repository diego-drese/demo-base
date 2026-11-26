<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use Illuminate\Support\Facades\Artisan;

/** "Fazer backup agora": o backup roda na fila (pode levar minutos) e fica registrado na auditoria. */
final class RequestBackup
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(): void
    {
        Artisan::queue('backup:run');
        $this->audit->record('system.backup_requested');
    }
}
