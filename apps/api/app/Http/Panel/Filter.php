<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Support\Time\LocalTime;
use Closure;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * Um filtro visível na barra da lista (o rodaro só tinha filtros pela URL). O valor vai na URL da tela e na chamada da
 * API com o nome da chave, então F5 e link compartilhado mantêm o filtro:
 *
 *   Filter::select('perfil', 'Perfil', [1 => 'Administrador'], fn ($q, $v) => $q->where('role_id', $v))
 *   Filter::select2('cidade', 'Cidade', 'cities', fn ($q, $v) => $q->where('city_id', $v))
 *   Filter::dateRange('cadastro', 'Cadastrado em', 'created_at')   // cadastro_de=2026-11-01&cadastro_ate=2026-11-30
 *   Filter::hidden('contato', fn ($q, $v) => $q->where('contact_id', $v))  // só pela URL (link de outra tela)
 */
final class Filter
{
    /** @var array<string, mixed> */
    private array $extra = [];

    /**
     * @param  Closure(Builder, string): Builder  $apply
     */
    private function __construct(public readonly string $key, public readonly string $label, public readonly string $type, private readonly Closure $apply) {}

    /**
     * @param  array<string|int, string>  $options  valor => rótulo
     * @param  Closure(Builder, string): Builder  $apply
     */
    public static function select(string $key, string $label, array $options, Closure $apply): self
    {
        $filter = new self($key, $label, 'select', $apply);
        $filter->extra['options'] = array_map(static fn ($value, $text) => ['value' => $value, 'label' => $text], array_keys($options), $options);

        return $filter;
    }

    /**
     * @param  Closure(Builder, string): Builder  $apply
     */
    public static function select2(string $key, string $label, string $source, Closure $apply): self
    {
        $filter = new self($key, $label, 'select2', $apply);
        $filter->extra['source'] = $source;

        return $filter;
    }

    /**
     * Período sobre uma coluna de data. O fim é inclusivo (até o fim do dia). Parâmetros: {key}_de e {key}_ate.
     * O dia é o do fuso de quem usa: "24/11" vai das 0h às 23h59 locais, convertidas para UTC (ADR-033).
     */
    public static function dateRange(string $key, string $label, string $column): self
    {
        return new self($key, $label, 'date_range', static function (Builder $query, string $value) use ($column): Builder {
            [$from, $to] = array_pad(explode('|', $value, 2), 2, '');
            if ($from !== '') {
                $query->where($column, '>=', app(LocalTime::class)->dayStart($from));
            }
            if ($to !== '') {
                $query->where($column, '<=', app(LocalTime::class)->dayEnd($to));
            }

            return $query;
        });
    }

    /**
     * Filtro só pela URL, sem controle na tela (ex.: a lista de um contato aberta a partir da ficha dele).
     *
     * @param  Closure(Builder, string): Builder  $apply
     */
    public static function hidden(string $key, Closure $apply): self
    {
        return new self($key, $key, 'hidden', $apply);
    }

    /**
     * O valor deste filtro na requisição, ou null. O período junta {key}_de e {key}_ate em "de|ate".
     *
     * @param  array<string, mixed>  $query
     */
    public function valueFrom(array $query): ?string
    {
        if ($this->type === 'date_range') {
            $from = $this->date($query[$this->key.'_de'] ?? null);
            $to = $this->date($query[$this->key.'_ate'] ?? null);

            return $from === '' && $to === '' ? null : $from.'|'.$to;
        }

        $value = $query[$this->key] ?? null;

        return is_string($value) && $value !== '' ? mb_substr($value, 0, 100) : null;
    }

    public function apply(Builder $query, string $value): Builder
    {
        return ($this->apply)($query, $value);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['key' => $this->key, 'label' => $this->label, 'type' => $this->type, ...$this->extra];
    }

    private function date(mixed $value): string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
    }
}
