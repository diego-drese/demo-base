<?php

declare(strict_types=1);

namespace App\Domain\Terms\Actions;

use App\Domain\Terms\Models\TermDocument;
use DomainException;

/** Jogar fora o rascunho (ADR-030). Só depois de existir uma versão publicada: antes disso, o rascunho é o documento. */
final class DiscardDraft
{
    public function __invoke(TermDocument $document): void
    {
        $draft = $document->draft()->first();
        if ($draft === null) {
            throw new DomainException('Este documento não tem rascunho.');
        }
        if (! $document->published()) {
            throw new DomainException('O documento ainda não tem versão publicada: edite o rascunho ou exclua o documento.');
        }
        $draft->delete();
    }
}
