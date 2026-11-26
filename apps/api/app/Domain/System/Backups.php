<?php

declare(strict_types=1);

namespace App\Domain\System;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use Spatie\Backup\BackupDestination\BackupDestinationFactory;
use Spatie\Backup\Config\Config;

/**
 * Os backups que existem nos discos de config/backup.php (base: BackupController do rodaro). Só lista e encontra:
 * gerar é a Action RequestBackup; apagar é só o `backup:clean`, pela política de retenção, nunca à mão.
 */
final class Backups
{
    /**
     * @return Collection<int, array{disk: string, path: string, name: string, date: CarbonInterface, size: int, backup: Backup}>
     */
    public function all(): Collection
    {
        return BackupDestinationFactory::createFromArray(app(Config::class))
            ->flatMap(static fn (BackupDestination $destination): Collection => $destination->isReachable()
                ? $destination->backups()->map(static fn (Backup $backup): array => [
                    'disk' => (string) $destination->diskName(),
                    'path' => $backup->path(),
                    'name' => basename($backup->path()),
                    'date' => $backup->date(),
                    'size' => (int) $backup->sizeInBytes(),
                    'backup' => $backup,
                ])
                : collect())
            ->sortByDesc(static fn (array $row): int => $row['date']->getTimestamp())
            ->values();
    }

    /** Só um arquivo que a lista mostra: nunca um caminho inventado pelo navegador. */
    public function find(string $disk, string $path): ?Backup
    {
        return $this->all()->first(static fn (array $row): bool => $row['disk'] === $disk && $row['path'] === $path)['backup'] ?? null;
    }

    public function newest(): ?CarbonInterface
    {
        return $this->all()->first()['date'] ?? null;
    }
}
