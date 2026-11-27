<?php

declare(strict_types=1);

namespace App\Domain\Terms\Actions;

use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Models\TermVersion;
use App\Domain\Terms\TermsText;
use DomainException;

/**
 * Escrever o rascunho da próxima versão (ADR-030), em Markdown. Só o rascunho é editável; não havendo, nasce um.
 */
final class SaveDraft
{
    public function __invoke(TermDocument $document, string $body, ?string $summary): TermVersion
    {
        $body = TermsText::clean($body);
        if ($body === '') {
            throw new DomainException('Escreva o texto do documento.');
        }

        $draft = $document->draft()->first() ?? new TermVersion(['document_id' => $document->id]);
        $draft->fill(['body' => $body, 'summary' => ($summary !== null && trim($summary) !== '') ? trim($summary) : null])->save();

        return $draft;
    }
}
