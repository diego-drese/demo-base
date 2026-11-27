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
 * Botão "Novo" de toda tela que declara form(): o formulário é o form() do Resource; salvar chama create() e abre a
 * ficha do registro criado.
 *
 * @extends Action<Model>
 */
final class CreateRecord extends Action
{
    public bool $standalone = true;

    /**
     * @param  resource<Model>  $resource
     */
    public function __construct(private readonly Resource $resource) {}

    public function key(): string
    {
        return 'novo';
    }

    public function label(): string
    {
        return 'Novo';
    }

    public function button(): string
    {
        return 'Salvar';
    }

    public function permission(): ?string
    {
        return $this->resource->managePermission();
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $this->resource->creatable($user);
    }

    public function fields(User $user, ?Model $record): array
    {
        return $this->resource->form($user, null);
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        $created = $this->resource->create($user, $data);

        return Outcome::open('Salvo.', (string) $this->resource::link($this->resource::class, $created->getKey()));
    }
}
