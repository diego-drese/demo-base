<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Algo que a pessoa faz numa tela (base: rodaro, no lugar das actions do Nova). Só junta o que foi digitado e chama a
 * regra em app/Domain, que confere de novo e recusa com uma mensagem legível (DomainException → 422).
 *
 *   - do registro: na ficha de um registro;
 *   - em lote ($bulk): nos registros marcados na lista;
 *   - avulsa ($standalone): botão em cima da lista, sem registro.
 *
 * Novo, Editar e Excluir NÃO precisam ser escritos: o Resource ganha sozinho ao declarar form() e deletable().
 *
 * @template TModel of Model
 */
abstract class Action
{
    public bool $bulk = false;

    public bool $standalone = false;

    /** Não dá para desfazer: botão vermelho e pede confirmação. */
    public bool $destructive = false;

    abstract public function key(): string;

    abstract public function label(): string;

    /** Permissão que o botão exige (some de quem não tem). Null = a mesma de abrir a tela. */
    public function permission(): ?string
    {
        return null;
    }

    /**
     * Ação que só abre outra tela: o botão vai direto para lá, sem formulário.
     *
     * @param  TModel|null  $record
     */
    public function link(User $user, ?Model $record): ?string
    {
        return null;
    }

    /** Explicação curta mostrada acima do formulário. */
    public function explanation(): ?string
    {
        return null;
    }

    public function button(): string
    {
        return $this->label();
    }

    /**
     * Se o botão aparece para este registro (o domínio ainda decide).
     *
     * @param  TModel|null  $record
     */
    public function visible(User $user, ?Model $record): bool
    {
        return true;
    }

    /**
     * @param  TModel|null  $record
     * @return list<Field>
     */
    public function fields(User $user, ?Model $record): array
    {
        return [];
    }

    /**
     * Valores iniciais do formulário (ex.: o registro atual, ao editar).
     *
     * @param  TModel|null  $record
     * @return array<string, mixed>
     */
    public function values(User $user, ?Model $record): array
    {
        return [];
    }

    /**
     * @param  Collection<int, TModel>  $records  vazio nas ações avulsas
     * @param  array<string, mixed>  $data  já validado pelos fields()
     */
    abstract public function run(User $user, Collection $records, array $data): Outcome;

    /**
     * @param  TModel|null  $record
     * @return array<string, mixed>
     */
    public function describe(User $user, ?Model $record): array
    {
        $link = $this->link($user, $record);
        $values = $this->values($user, $record);

        return [
            'key' => $this->key(),
            'label' => $this->label(),
            'button' => $this->button(),
            'explanation' => $this->explanation(),
            'destructive' => $this->destructive,
            ...($link !== null ? ['link' => $link] : []),
            ...($values !== [] ? ['values' => $values] : []),
            'fields' => array_map(static fn (Field $field) => $field->toArray(), $this->fields($user, $record)),
        ];
    }
}
