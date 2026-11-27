<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Terms\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Terms\Acceptors;
use App\Domain\Terms\Actions\PublishVersion;
use App\Domain\Terms\Fronts;
use App\Domain\Terms\Models\TermDocument;
use App\Http\Panel\Action;
use App\Http\Panel\Field;
use App\Http\Panel\Outcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Publicar o rascunho (ADR-030). Antes de confirmar, mostra quantas pessoas aceitaram uma versão anterior (as que serão
 * avisadas) e deixa escolher os canais além do sino (e-mail e push já marcados). O aviso sai pela fila, em lotes.
 *
 * @extends Action<TermDocument>
 */
final class PublishDraft extends Action
{
    public bool $destructive = true;

    public function key(): string
    {
        return 'publicar';
    }

    public function label(): string
    {
        return 'Publicar versão';
    }

    public function button(): string
    {
        return 'Publicar';
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $record instanceof TermDocument && $record->draft()->exists();
    }

    public function fields(User $user, ?Model $record): array
    {
        /** @var TermDocument $record */
        $impacted = app(Acceptors::class)->countEarlier($record);
        $who = Fronts::label($record->audience);
        $fields = [
            Field::note($record->mandatory
                ? "A versão congela e vale na hora. Todo mundo de \"{$who}\" precisa aceitá-la no próximo acesso para continuar usando o sistema."
                : 'A versão congela e vale na hora. O documento é informativo: ninguém precisa aceitar.'),
        ];
        if ($impacted === 0) {
            $fields[] = Field::note('Ninguém aceitou uma versão anterior: não há quem avisar.');

            return $fields;
        }

        $fields[] = Field::note(number_format($impacted, 0, ',', '.').($impacted === 1 ? ' pessoa aceitou' : ' pessoas aceitaram').' uma versão anterior e '.($impacted === 1 ? 'será avisada' : 'serão avisadas').' no sino. Pessoas desativadas ficam de fora.');
        $channels = app(Notifier::class)->channels();
        $fields[] = Field::select('channels', 'Avisar também por', $channels)->multiple()->default(array_keys($channels))
            ->help('Cada pessoa ainda pode ter desligado o canal em "Meu perfil". O envio sai pela fila, em lotes, no horário comercial.');

        return $fields;
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        $result = app(PublishVersion::class)($records->firstOrFail(), array_values((array) ($data['channels'] ?? [])), $user->id, $user->name);
        $number = $result['version']->number;

        return Outcome::done($result['impacted'] === 0
            ? "Versão {$number} publicada."
            : "Versão {$number} publicada. O aviso para {$result['impacted']} ".($result['impacted'] === 1 ? 'pessoa' : 'pessoas').' saiu para a fila.');
    }
}
