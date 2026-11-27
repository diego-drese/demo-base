<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Terms\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Terms\Models\TermDocument;
use App\Http\Panel\Action;
use App\Http\Panel\Outcome;
use App\Http\Panel\Resources\Terms\TermAcceptancesScreen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Abre a lista de aceites deste documento (com exportar).
 *
 * @extends Action<TermDocument>
 */
final class ViewAcceptances extends Action
{
    public function key(): string
    {
        return 'ver-aceites';
    }

    public function label(): string
    {
        return 'Ver aceites';
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $record instanceof TermDocument && $record->published();
    }

    public function link(User $user, ?Model $record): ?string
    {
        return $record === null ? null : TermAcceptancesScreen::path().'?documento='.$record->getKey();
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        return Outcome::done('');
    }
}
