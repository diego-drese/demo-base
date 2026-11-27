<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Terms\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Terms\Actions\DiscardDraft;
use App\Domain\Terms\Models\TermDocument;
use App\Http\Panel\Action;
use App\Http\Panel\Outcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Jogar fora o rascunho (ADR-030). A versão em vigor continua valendo.
 *
 * @extends Action<TermDocument>
 */
final class DiscardDraftAction extends Action
{
    public bool $destructive = true;

    public function key(): string
    {
        return 'descartar-rascunho';
    }

    public function label(): string
    {
        return 'Descartar rascunho';
    }

    public function explanation(): ?string
    {
        return 'O texto do rascunho se perde. A versão em vigor continua valendo.';
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $record instanceof TermDocument && $record->published() && $record->draft()->exists();
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        app(DiscardDraft::class)($records->firstOrFail());

        return Outcome::done('Rascunho descartado.');
    }
}
