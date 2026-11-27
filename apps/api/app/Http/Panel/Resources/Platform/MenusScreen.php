<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Platform;

use App\Domain\Identity\Actions\CustomizeMenuItem;
use App\Domain\Identity\Models\MenuItem;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Field;
use App\Http\Panel\Resource;
use App\Http\Panel\Resources\Platform\Actions\ResetToCode;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Menus dos apps (ADR-031), na área da plataforma. Os itens vêm do código (telas, módulos, config/menu.php) e o
 * `permissions:sync` sempre atualiza o padrão. Aqui se troca nome, ícone, grupo, ordem e "escondido", por cima do código;
 * "Voltar ao padrão do código" desfaz. Órfão = sumiu do código (sai do menu); apagar de vez só ele.
 *
 * @extends resource<MenuItem>
 */
final class MenusScreen extends Resource
{
    private const array APPS = ['web' => 'Equipe', 'portal' => 'Portal'];

    public static function key(): string
    {
        return 'menus';
    }

    public static function path(): string
    {
        return '/plataforma/menus';
    }

    public static function label(): string
    {
        return 'Menus';
    }

    public static function icon(): string
    {
        return 'menu';
    }

    public static function menuGroup(): string
    {
        return 'Menus e permissões';
    }

    public static function menuOrder(): int
    {
        return 10;
    }

    public static function group(): string
    {
        return 'Sistema';
    }

    public function permission(): string
    {
        return 'system.panel';
    }

    public function query(User $user): Builder
    {
        return MenuItem::query();
    }

    public function columns(): array
    {
        return [
            'label' => ['Nome', 'strong'],
            'app' => ['App', 'badge'],
            'place' => 'Onde',
            'icon' => ['Ícone', 'muted'],
            'source' => ['Origem', 'muted'],
            'order' => ['Ordem', 'muted', 'right'],
            'status' => ['Situação', 'badge'],
        ];
    }

    public function row(Model $record): array
    {
        return [
            'label' => ['text' => $record->effectiveLabel(), 'sub' => $record->kind === 'group' ? 'Grupo' : $record->key],
            'app' => self::badge(self::APPS[$record->app] ?? $record->app),
            'place' => $record->kind === 'group' ? ($record->area === 'platform' ? 'Plataforma' : 'Sistema') : ($record->area === 'platform' ? 'Plataforma · ' : '').$record->effectiveGroup(),
            'icon' => $record->effectiveIcon(),
            'source' => $record->source ?? '—',
            'order' => $record->effectiveOrder(),
            'status' => self::status($record),
        ];
    }

    public function title(Model $record): string
    {
        return $record->effectiveLabel();
    }

    public function subtitle(Model $record): ?string
    {
        return ($record->kind === 'group' ? 'Grupo do menu' : 'Item do menu · '.$record->key).' · '.(self::APPS[$record->app] ?? $record->app);
    }

    public function situations(): array
    {
        return [
            'equipe' => ['Equipe', static fn (Builder $query) => $query->where('app', 'web')->whereNull('orphaned_at')],
            'portal' => ['Portal', static fn (Builder $query) => $query->where('app', 'portal')->whereNull('orphaned_at')],
            'alterados' => ['Alterados', static fn (Builder $query) => $query->whereNull('orphaned_at')->where(fn (Builder $inner) => $inner->whereNotNull('label')->orWhereNotNull('group_label')->orWhereNotNull('icon')->orWhereNotNull('sort')->orWhere('hidden', true))],
            'orfaos' => ['Órfãos', static fn (Builder $query) => $query->whereNotNull('orphaned_at')],
        ];
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('default_label', 'like', "%{$term}%")->orWhere('label', 'like', "%{$term}%")->orWhere('key', 'like', "%{$term}%"));
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderBy('app')->orderBy('area')->orderByRaw('coalesce(group_label, default_group, default_label)')->orderBy('kind')->orderByRaw('coalesce(sort, default_order)');
    }

    public function detail(Model $record, User $user): array
    {
        $rows = [
            ['field' => 'Nome', 'code' => $record->default_label, 'screen' => $record->label ?? '—'],
            ['field' => 'Ícone', 'code' => $record->default_icon, 'screen' => $record->icon ?? '—'],
            ['field' => 'Ordem', 'code' => (string) $record->default_order, 'screen' => $record->sort === null ? '—' : (string) $record->sort],
            ['field' => 'Escondido', 'code' => 'Não', 'screen' => $record->hidden ? 'Sim' : '—'],
        ];
        if ($record->kind === 'item') {
            array_splice($rows, 1, 0, [['field' => 'Grupo', 'code' => (string) $record->default_group, 'screen' => $record->group_label ?? '—']]);
        }

        return [
            ['title' => 'Item', 'items' => [
                self::item('Endereço', $record->kind === 'item' ? $record->key : null),
                self::item('Permissão para ver', $record->permission ?? 'Todos que entram'),
                self::item('Origem (onde o código declara)', $record->source),
                self::item('Situação', self::status($record)['text']),
            ]],
            [
                'title' => 'Código e troca',
                'description' => 'O código manda no padrão e o sync sempre atualiza. A troca feita aqui fica por cima ("—" = vale o código).',
                'table' => ['columns' => ['field' => 'Campo', 'code' => 'Do código', 'screen' => ['Trocado aqui', 'strong']], 'rows' => $rows],
            ],
        ];
    }

    public function actions(): array
    {
        return [new ResetToCode];
    }

    public function creatable(User $user): bool
    {
        return false;
    }

    public function editable(User $user, Model $record): bool
    {
        return $record->orphaned_at === null;
    }

    public function form(User $user, ?Model $record): array
    {
        $fields = [Field::text('label', 'Nome', 120)->required()->width('half')];
        if ($record?->kind === 'item') {
            $groups = MenuItem::query()->current()->where('app', $record->app)->where('kind', 'group')->where('area', $record->area)->get()
                ->mapWithKeys(fn (MenuItem $group) => [$group->default_label => $group->effectiveLabel()])->all();
            $fields[] = Field::select('group', 'Grupo', $groups)->required()->width('half');
        }

        return [
            ...$fields,
            Field::icon('icon', 'Ícone')->required(),
            Field::number('order', 'Ordem', -1000, 1000)->width('small')->help('Menor vem antes.'),
            Field::boolean('hidden', 'Esconder do menu (a tela continua existindo e a permissão continua valendo)'),
        ];
    }

    public function formValues(User $user, Model $record): array
    {
        return [
            'label' => $record->effectiveLabel(),
            'group' => $record->effectiveGroup(),
            'icon' => $record->effectiveIcon(),
            'order' => $record->effectiveOrder(),
            'hidden' => $record->hidden,
        ];
    }

    public function update(User $user, Model $record, array $data): void
    {
        app(CustomizeMenuItem::class)(MenuItem::query()->findOrFail($record->getKey()), $data);
    }

    public function deletable(User $user, Model $record): bool
    {
        return $record->orphaned_at !== null;
    }

    /** @return array{text: string, tone: string} */
    private static function status(MenuItem $item): array
    {
        return match (true) {
            $item->orphaned_at !== null => self::badge('Órfão', 'danger'),
            $item->hidden => self::badge('Escondido', 'warning'),
            $item->customized() => self::badge('Alterado', 'info'),
            default => self::badge('Do código'),
        };
    }
}
