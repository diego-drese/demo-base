<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\System;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\System\Actions\RequestBackup;
use App\Domain\System\Backups;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Plataforma → Backups (só super administrador; base: rodaro): listar, fazer agora e baixar. Baixar fica na auditoria. */
final class BackupsController
{
    public function __construct(private readonly Backups $backups) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => [
            'enabled' => (bool) config('backup.enabled'),
            'disks' => array_values((array) config('backup.backup.destination.disks')),
            'encrypted' => (string) config('backup.backup.password') !== '',
            'backups' => $this->backups->all()->map(static fn (array $row): array => [
                'disk' => $row['disk'],
                'path' => $row['path'],
                'name' => $row['name'],
                'date' => $row['date']->toIso8601String(),
                'size' => $row['size'],
                'download' => '/api/v1/system/backups/download?'.http_build_query(['disco' => $row['disk'], 'arquivo' => $row['path']]),
            ])->all(),
        ]]);
    }

    public function store(RequestBackup $request): JsonResponse
    {
        $request();

        return response()->json(['data' => ['message' => 'Backup pedido. Ele aparece aqui em alguns minutos.']], 202);
    }

    public function download(Request $request, AuditLogger $audit): StreamedResponse
    {
        $data = $request->validate(['disco' => ['required', 'string', 'max:100'], 'arquivo' => ['required', 'string', 'max:500']]);
        $backup = $this->backups->find($data['disco'], $data['arquivo']);
        abort_if($backup === null, 404, 'Backup não encontrado.');

        $audit->record('system.backup_downloaded', metadata: ['disk' => $data['disco'], 'file' => basename($data['arquivo'])]);

        return response()->streamDownload(static function () use ($backup): void {
            $stream = $backup->stream();
            fpassthru($stream);
            fclose($stream);
        }, basename($data['arquivo']), ['Content-Type' => 'application/zip']);
    }
}
