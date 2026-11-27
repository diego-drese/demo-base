<?php

declare(strict_types=1);

namespace App\Domain\Terms\Actions;

use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Models\TermVersion;
use App\Support\SafeHtml;
use DomainException;

/**
 * Escrever o rascunho da próxima versão (ADR-030). Só o rascunho é editável; não havendo, nasce um. O HTML do editor é
 * limpo (SafeHtml), porque vai para a página pública.
 */
final class SaveDraft
{
    public function __invoke(TermDocument $document, string $body, ?string $summary): TermVersion
    {
        $body = SafeHtml::clean($body);
        if (trim(strip_tags($body)) === '') {
            throw new DomainException('Escreva o texto do documento.');
        }

        $draft = $document->draft()->first() ?? new TermVersion(['document_id' => $document->id]);
        $draft->fill(['body' => $body, 'summary' => ($summary !== null && trim($summary) !== '') ? trim($summary) : null])->save();

        return $draft;
    }
}
