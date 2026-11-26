<?php

declare(strict_types=1);

namespace App\Http\Panel\Actions;

use App\Domain\Identity\Models\User;
use App\Http\Panel\Action;
use App\Http\Panel\Outcome;
use App\Http\Panel\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Botão "Excluir" (vermelho, pede confirmação) de toda tela que sobrescreve deletable(). Vale na ficha e em lote; só
 * aparece nos registros em que deletable() diz sim.
 *
 * @extends Action<Model>
 */
final class DeleteRecord extends Action
{
    public bool $bulk = true;

    public bool $destructive = true;

    /**
     * @param  resource<Model>  $resource
     */
    public function __construct(private readonly Resource $resource) {}

    public function key(): string
    {
        return 'excluir';
    }

    public function label(): string
    {
        return 'Excluir';
    }

    public function explanation(): ?string
    {
        return 'Não dá para desfazer.';
    }

    public function button(): string
    {
        return 'Sim, excluir';
    }

    public function permission(): ?string
    {
        return $this->resource->managePermission();
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $record === null || $this->resource->deletable($user, $record);
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        $records->each(fn (Model $record) => $this->resource->delete($user, $record));

        return Outcome::done($records->count() === 1 ? 'Excluído.' : $records->count().' excluídos.');
    }
}
