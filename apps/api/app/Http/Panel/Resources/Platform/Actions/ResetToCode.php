<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Platform\Actions;

use App\Domain\Identity\Actions\CustomizePermission;
use App\Domain\Identity\Actions\ResetMenuItem;
use App\Domain\Identity\Models\MenuItem;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Action;
use App\Http\Panel\Outcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * "Voltar ao padrão do código" (ADR-031): apaga as trocas feitas na tela de Menus ou de Permissões. Na ficha e em lote.
 *
 * @extends Action<MenuItem|Permission>
 */
final class ResetToCode extends Action
{
    public bool $bulk = true;

    public function key(): string
    {
        return 'voltar-ao-padrao';
    }

    public function label(): string
    {
        return 'Voltar ao padrão do código';
    }

    public function explanation(): ?string
    {
        return 'As trocas feitas aqui somem e vale de novo o que o código declara.';
    }

    public function visible(User $user, ?Model $record): bool
    {
        return match (true) {
            $record instanceof MenuItem => $record->customized(),
            $record instanceof Permission => $record->custom_label !== null || $record->custom_group !== null,
            default => true,
        };
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        foreach ($records as $record) {
            if ($record instanceof MenuItem) {
                app(ResetMenuItem::class)($record);
            } elseif ($record instanceof Permission) {
                app(CustomizePermission::class)($record, $record->label, $record->group);
            }
        }

        return Outcome::done($records->count() === 1 ? 'Voltou ao padrão do código.' : "{$records->count()} voltaram ao padrão do código.");
    }
}
