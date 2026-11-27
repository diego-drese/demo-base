<?php

declare(strict_types=1);

namespace App\Domain\Terms\Actions;

use App\Domain\Terms\Acceptors;
use App\Domain\Terms\CurrentTerms;
use App\Domain\Terms\Jobs\AnnounceVersionJob;
use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Models\TermVersion;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Publicar o rascunho (ADR-030): a versão ganha um número, congela e vale na hora. Todo mundo do front precisa aceitar
 * no próximo acesso (se o documento é obrigatório). Quem aceitou uma versão anterior é avisado pela fila: o sino sempre,
 * e os canais que quem publicou marcou (e-mail, push).
 */
final class PublishVersion
{
    public function __construct(private readonly Acceptors $acceptors) {}

    /**
     * @param  list<string>  $channels  "email", "push"
     * @return array{version: TermVersion, impacted: int}
     */
    public function __invoke(TermDocument $document, array $channels, int $publisherId, string $publisherName): array
    {
        return DB::transaction(function () use ($document, $channels, $publisherId, $publisherName): array {
            $document = TermDocument::query()->lockForUpdate()->findOrFail($document->id);
            $draft = $document->draft()->first();
            if ($draft === null) {
                throw new DomainException('Não há rascunho para publicar. Edite o rascunho primeiro.');
            }
            if (trim(strip_tags($draft->body)) === '') {
                throw new DomainException('O rascunho está vazio.');
            }

            $draft->forceFill([
                'number' => (int) $document->versions()->max('number') + 1,
                'published_at' => CarbonImmutable::now(),
                'published_by_id' => $publisherId,
                'published_by_name' => $publisherName,
                'notify_channels' => array_values($channels),
            ])->save();
            $document->forceFill(['current_version_id' => $draft->id])->save();
            CurrentTerms::forget();

            $impacted = $this->acceptors->countEarlier($document, $draft);
            if ($impacted > 0) {
                AnnounceVersionJob::dispatch($draft->id)->afterCommit();
            }

            return ['version' => $draft, 'impacted' => $impacted];
        });
    }
}
