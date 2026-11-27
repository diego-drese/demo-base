<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Terms\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Terms\Actions\SaveDraft;
use App\Domain\Terms\Models\TermDocument;
use App\Http\Panel\Action;
use App\Http\Panel\Field;
use App\Http\Panel\Outcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Escrever a próxima versão (ADR-030). Sem rascunho, começa do texto em vigor. Salvar não publica.
 *
 * @extends Action<TermDocument>
 */
final class EditDraft extends Action
{
    public function key(): string
    {
        return 'rascunho';
    }

    public function label(): string
    {
        return 'Editar rascunho';
    }

    public function button(): string
    {
        return 'Salvar rascunho';
    }

    public function explanation(): ?string
    {
        return 'O rascunho não vale para ninguém até ser publicado. Depois de publicada, a versão não muda mais.';
    }

    public function fields(User $user, ?Model $record): array
    {
        return [
            Field::markdown('body', 'Texto (Markdown)')->required(),
            Field::textarea('summary', 'O que mudou', 1000)->help('Aparece para quem aceitou a versão anterior, no aviso e na tela de aceitar.'),
        ];
    }

    public function values(User $user, ?Model $record): array
    {
        /** @var TermDocument $record */
        $draft = $record->draft()->first();

        return ['body' => $draft?->body ?? $record->currentVersion?->body ?? '', 'summary' => $draft?->summary];
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        app(SaveDraft::class)($records->firstOrFail(), (string) $data['body'], $data['summary'] ?? null);

        return Outcome::done('Rascunho salvo. Publique quando estiver pronto.');
    }
}
