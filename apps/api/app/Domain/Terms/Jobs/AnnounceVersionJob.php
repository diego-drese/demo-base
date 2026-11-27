<?php

declare(strict_types=1);

namespace App\Domain\Terms\Jobs;

use App\Domain\Terms\Acceptors;
use App\Domain\Terms\Models\TermVersion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Uma versão nova foi publicada (ADR-030): separa quem aceitou uma versão anterior em lotes de 200 e põe um
 * AnnounceVersionBatchJob na fila para cada lote. Milhares de pessoas não travam a tela nem um único job.
 */
final class AnnounceVersionJob implements ShouldQueue
{
    use Queueable;

    public const int BATCH = 200;

    public int $tries = 3;

    public function __construct(public readonly int $versionId) {}

    public function handle(Acceptors $acceptors): void
    {
        $version = TermVersion::query()->with('document')->find($this->versionId);
        if ($version === null) {
            return;
        }

        $acceptors->earlier($version->document, $version)
            ->orderBy('account_type')
            ->orderBy('account_id')
            ->chunk(self::BATCH, function ($people) use ($version): void {
                foreach ($people->groupBy('account_type') as $type => $group) {
                    AnnounceVersionBatchJob::dispatch($version->id, (string) $type, $group->pluck('account_id')->map(static fn ($id) => (int) $id)->values()->all());
                }
            });
    }
}
