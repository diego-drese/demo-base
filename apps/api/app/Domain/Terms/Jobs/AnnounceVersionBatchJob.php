<?php

declare(strict_types=1);

namespace App\Domain\Terms\Jobs;

use App\Domain\Identity\Ports\People;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Terms\Models\TermVersion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Avisa um lote de quem aceitou a versão anterior (ADR-030): sino sempre, e-mail e push se quem publicou marcou (e se a
 * pessoa não desligou). Pessoa desativada fica de fora. Soma no contador de avisados da versão.
 */
final class AnnounceVersionBatchJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @param  list<int>  $accountIds */
    public function __construct(public readonly int $versionId, public readonly string $accountType, public readonly array $accountIds) {}

    public function handle(People $people, Notifier $notifier): void
    {
        $version = TermVersion::query()->with('document')->find($this->versionId);
        if ($version === null) {
            return;
        }
        $document = $version->document;

        $sent = $notifier->notify(
            'terms.updated',
            $people->active($this->accountType, $this->accountIds),
            "Nova versão: {$document->name}",
            $version->summary ?? 'O texto mudou. Leia a nova versão; no próximo acesso o sistema pede o seu aceite.',
            '/termos/'.$document->slug,
            ['action_label' => 'Ler a nova versão'],
            $version->notify_channels ?? [],
        );

        if ($sent > 0) {
            TermVersion::query()->whereKey($version->id)->increment('notified_count', $sent);
        }
    }
}
