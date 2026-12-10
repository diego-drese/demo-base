<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Domain\Identity\Models\User;
use App\Http\Panel\Actions\CreateRecord;
use App\Http\Panel\Actions\DeleteRecord;
use App\Http\Panel\Actions\UpdateRecord;
use App\Support\Modules\ModuleSwitch;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma tela de lista/cadastro (ADR-011; base: Resource do rodaro, que substituiu o Nova). A classe declara TUDO o que a
 * tela mostra e faz; a tela Vue é genérica (ResourceScreen). Receita: docs/PADROES.md, "Criar uma tela de cadastro".
 *
 * Obrigatório: key, path, label, permission, query, columns, row, title.
 * Opcional: situações (pílulas), filtros, busca, ordem, colunas ordenáveis, ficha (detail), ações,
 * cadastro (form + create + update → botões Novo e Editar), exclusão (deletable + delete → botão Excluir), exportar.
 *
 * @template TModel of Model
 */
abstract class Resource
{
    /** Chave na API: /api/v1/resources/{key}. Minúsculas e hífen (ex.: "contatos"). */
    abstract public static function key(): string;

    /** Endereço da tela no app (ex.: /cadastros/contatos). A ficha abre em {path}?abrir={id}. */
    abstract public static function path(): string;

    /** Nome da tela (título e item da lista de permissões). Ex.: "Contatos". */
    abstract public static function label(): string;

    /** Grupo da tela na lista de permissões e no menu. Ex.: "Cadastros". */
    public static function group(): string
    {
        return 'Cadastros';
    }

    /** Ícone no menu (nome do UiIcon, packages/ui/src/icons.ts). ADR-031. */
    public static function icon(): string
    {
        return 'list';
    }

    /** Grupo no menu (padrão: o mesmo da lista de permissões). */
    public static function menuGroup(): string
    {
        return static::group();
    }

    /** Nome no menu (padrão: o da tela). */
    public static function menuLabel(): string
    {
        return static::label();
    }

    /** Ordem dentro do grupo no menu (menor vem antes). */
    public static function menuOrder(): int
    {
        return 50;
    }

    /** Se a tela aparece no menu (uma tela aberta só por link de outra pode ficar fora). */
    public static function inMenu(): bool
    {
        return true;
    }

    /**
     * O módulo da tela (ADR-037): o da pasta (Resources/<Modulo>/). Módulo desligado, a tela some do menu e da tela
     * Perfis e a API responde 404. Null: a tela não é de módulo que desliga (ex.: Resources/Platform, Identity), nunca
     * some.
     */
    public static function module(): ?string
    {
        $module = app(ModuleSwitch::class)->owner(static::class);

        return $module !== null && $module->canBeDisabled() ? $module->name() : null;
    }

    /** Permissão para abrir a tela e ver os registros. Ex.: "contacts.view". */
    abstract public function permission(): string;

    /** Permissão para criar, editar e excluir. Null = a mesma de ver. Ex.: "contacts.manage". */
    public function managePermission(): ?string
    {
        return null;
    }

    /**
     * Os registros que esta pessoa vê.
     *
     * @return Builder<TModel>
     */
    abstract public function query(User $user): Builder;

    /**
     * Colunas: chave => rótulo, ou chave => [rótulo, tipo, alinhamento]. Tipos: text, strong, muted, money (centavos),
     * date, datetime, boolean, badge, multiline.
     *
     * @return array<string, string|array{0: string, 1?: string, 2?: string}>
     */
    abstract public function columns(): array;

    /**
     * Uma linha da lista: chave da coluna => valor (ou ['text', 'sub', 'tone', 'to']).
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    abstract public function row(Model $record): array;

    /**
     * Título da ficha do registro.
     *
     * @param  TModel  $record
     */
    abstract public function title(Model $record): string;

    /**
     * @param  TModel  $record
     */
    public function subtitle(Model $record): ?string
    {
        return null;
    }

    /**
     * Relações carregadas junto (evita N+1).
     *
     * @return array<int|string, mixed>
     */
    public function with(): array
    {
        return [];
    }

    /**
     * Pílulas de situação, a primeira é a padrão: chave => [rótulo, filtro]. Ex.: 'ativos' => ['Ativos', fn ($q) => $q->where('active', true)].
     *
     * @return array<string, array{0: string, 1: callable(Builder): Builder}>
     */
    public function situations(): array
    {
        return [];
    }

    /**
     * @return list<Filter>
     */
    public function filters(): array
    {
        return [];
    }

    /** O que a caixa "Buscar" procura. Padrão: o número do registro. */
    public function search(Builder $query, string $term): Builder
    {
        return ctype_digit($term) ? $query->whereKey((int) $term) : $query;
    }

    /**
     * Colunas que a pessoa pode ordenar clicando no título: chave da coluna => coluna do banco.
     *
     * @return array<string, string>
     */
    public function sortable(): array
    {
        return [];
    }

    /** Ordem padrão (quando a pessoa não escolheu uma coluna). */
    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderByDesc($query->getModel()->getQualifiedKeyName());
    }

    /**
     * Seções da ficha: ['title' => ..., 'items' => [Resource::item(...)]] ou ['title' => ..., 'table' => ['columns', 'rows']].
     *
     * @param  TModel  $record
     * @return list<array<string, mixed>>
     */
    public function detail(Model $record, User $user): array
    {
        return [];
    }

    /**
     * Ações próprias da tela (além de Novo, Editar e Excluir).
     *
     * @return list<Action<TModel>>
     */
    public function actions(): array
    {
        return [];
    }

    // ---- cadastro: declarar form() liga os botões Novo e Editar ---------------------------------------------

    /**
     * Campos do cadastro. $record null = novo. Vazio = a tela não cadastra nem edita.
     *
     * @param  TModel|null  $record
     * @return list<Field>
     */
    public function form(User $user, ?Model $record): array
    {
        return [];
    }

    /**
     * Valores do formulário de edição (padrão: os atributos do registro com o nome dos campos).
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    public function formValues(User $user, Model $record): array
    {
        $values = [];
        foreach ($this->form($user, $record) as $field) {
            if ($field->isInput()) {
                $values[$field->key] = $record->getAttribute($field->key);
            }
        }

        return $values;
    }

    /** Se o botão Novo aparece (ex.: uma tela que só edita o que vem do código, como Menus). */
    public function creatable(User $user): bool
    {
        return true;
    }

    /**
     * Se o botão Editar aparece para este registro (ex.: um perfil de sistema não se edita). O domínio confere de novo.
     *
     * @param  TModel  $record
     */
    public function editable(User $user, Model $record): bool
    {
        return true;
    }

    /**
     * @param  array<string, mixed>  $data  já validado
     * @return TModel
     */
    public function create(User $user, array $data): Model
    {
        throw new \LogicException(static::class.' declara form() mas não implementa create().');
    }

    /**
     * @param  TModel  $record
     * @param  array<string, mixed>  $data  já validado
     */
    public function update(User $user, Model $record, array $data): void
    {
        throw new \LogicException(static::class.' declara form() mas não implementa update().');
    }

    // ---- exclusão: deletable() true liga o botão Excluir ----------------------------------------------------

    /**
     * @param  TModel  $record
     */
    public function deletable(User $user, Model $record): bool
    {
        return false;
    }

    /**
     * @param  TModel  $record
     */
    public function delete(User $user, Model $record): void
    {
        $record->delete();
    }

    /** O botão Exportar (CSV/XLSX do que está filtrado). */
    public function exportable(): bool
    {
        return true;
    }

    /**
     * Todas as ações da tela: as próprias e as de cadastro que valem para ela.
     *
     * @return list<Action<TModel>>
     */
    public function allActions(): array
    {
        $builtIn = [];
        if ($this->overrides('form')) {
            $builtIn[] = new CreateRecord($this);
            $builtIn[] = new UpdateRecord($this);
        }
        if ($this->overrides('deletable')) {
            $builtIn[] = new DeleteRecord($this);
        }

        return [...$builtIn, ...$this->actions()];
    }

    /** Se a tela sobrescreveu este método (form, deletable): é assim que os botões prontos aparecem. */
    private function overrides(string $method): bool
    {
        return (new \ReflectionMethod($this, $method))->getDeclaringClass()->getName() !== self::class;
    }

    // ---- ajudantes para linhas e fichas ---------------------------------------------------------------------

    public static function date(?CarbonInterface $date): ?string
    {
        return $date?->toDateString();
    }

    public static function dateTime(?CarbonInterface $date): ?string
    {
        return $date?->toIso8601String();
    }

    /**
     * @param  'neutral'|'success'|'warning'|'danger'|'info'  $tone
     * @return array{text: string, tone: string}
     */
    public static function badge(string $text, string $tone = 'neutral'): array
    {
        return ['text' => $text, 'tone' => $tone];
    }

    /**
     * Endereço de um registro de outra tela: abre a ficha dele.
     *
     * @param  class-string<resource<Model>>  $resource
     */
    public static function link(string $resource, int|string|null $id): ?string
    {
        return $id === null ? null : $resource::path().'?abrir='.$id;
    }

    /**
     * Um item da ficha.
     *
     * @return array{label: string, value: mixed, kind?: string, to?: string|null, copy?: bool}
     */
    public static function item(string $label, mixed $value, string $kind = 'text', ?string $to = null, bool $copy = false): array
    {
        return array_filter(['label' => $label, 'value' => $value, 'kind' => $kind, 'to' => $to, 'copy' => $copy ?: null], static fn ($v) => $v !== null);
    }
}
