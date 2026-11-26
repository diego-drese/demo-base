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
 * Botão "Editar" na ficha de toda tela que declara form(): o formulário vem preenchido (formValues) e salvar chama
 * update().
 *
 * @extends Action<Model>
 */
final class UpdateRecord extends Action
{
    /**
     * @param  resource<Model>  $resource
     */
    public function __construct(private readonly Resource $resource) {}

    public function key(): string
    {
        return 'editar';
    }

    public function label(): string
    {
        return 'Editar';
    }

    public function button(): string
    {
        return 'Salvar';
    }

    public function permission(): ?string
    {
        return $this->resource->managePermission();
    }

    public function fields(User $user, ?Model $record): array
    {
        return $this->resource->form($user, $record);
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $record === null || $this->resource->editable($user, $record);
    }

    public function values(User $user, ?Model $record): array
    {
        return $record === null ? [] : $this->resource->formValues($user, $record);
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        $this->resource->update($user, $records->firstOrFail(), $data);

        return Outcome::done('Salvo.');
    }
}
