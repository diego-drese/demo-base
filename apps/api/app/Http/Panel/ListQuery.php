<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Domain\Identity\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * A consulta de uma lista a partir da URL: situação (pílula), busca, filtros e ordem. A lista e o exportar usam esta
 * mesma classe, então exportar traz exatamente o que a pessoa está vendo.
 *
 * Parâmetros: situacao, busca, ordem (coluna; "-coluna" = decrescente) e um por filtro (período: {chave}_de/_ate).
 */
final class ListQuery
{
    public readonly ?string $situation;

    public readonly string $term;

    public readonly ?string $sort;

    /** @var array<string, string> filtros ativos: chave => valor */
    public readonly array $active;

    /**
     * @param  resource<Model>  $screen
     */
    public function __construct(private readonly Resource $screen, private readonly User $user, Request $request)
    {
        $situations = $screen->situations();
        $sortable = array_keys($screen->sortable());
        $validated = $request->validate([
            'situacao' => ['nullable', 'string', $situations === [] ? 'prohibited' : 'in:'.implode(',', array_keys($situations))],
            'busca' => ['nullable', 'string', 'max:100'],
            'ordem' => ['nullable', 'string', 'in:'.implode(',', [...$sortable, ...array_map(static fn ($key) => '-'.$key, $sortable)])],
        ]);

        $this->situation = $validated['situacao'] ?? array_key_first($situations);
        $this->term = trim((string) ($validated['busca'] ?? ''));
        $this->sort = $validated['ordem'] ?? null;

        $active = [];
        foreach ($screen->filters() as $filter) {
            $value = $filter->valueFrom($request->query());
            if ($value !== null) {
                $active[$filter->key] = $value;
            }
        }
        $this->active = $active;
    }

    /** Busca e filtros, sem a situação (as contagens das pílulas partem daqui). */
    public function base(): Builder
    {
        $query = $this->screen->query($this->user);
        foreach ($this->screen->filters() as $filter) {
            if (isset($this->active[$filter->key])) {
                $query = $filter->apply($query, $this->active[$filter->key]);
            }
        }

        return $this->term === '' ? $query : $this->screen->search($query, $this->term);
    }

    /** A lista como a pessoa vê: base + situação + ordem + relações. */
    public function rows(): Builder
    {
        $query = $this->base();
        $situations = $this->screen->situations();
        if ($this->situation !== null) {
            $query = $situations[$this->situation][1]($query);
        }
        $query = $query->with($this->screen->with());

        if ($this->sort !== null) {
            $key = ltrim($this->sort, '-');
            $column = $this->screen->sortable()[$key];

            return $query->orderBy($column, str_starts_with($this->sort, '-') ? 'desc' : 'asc')->orderBy($query->getModel()->getQualifiedKeyName());
        }

        return $this->screen->order($query, $this->situation);
    }

    /**
     * Contagem de cada pílula com a busca e os filtros de agora.
     *
     * @return list<array{key: string, label: string, count: int}>
     */
    public function counts(): array
    {
        $counts = [];
        foreach ($this->screen->situations() as $key => [$label, $filter]) {
            $counts[] = ['key' => $key, 'label' => $label, 'count' => $filter($this->base())->count()];
        }

        return $counts;
    }

    /**
     * Colunas no formato da tela: chave, rótulo, tipo, alinhamento e se ordena.
     *
     * @param  resource<Model>  $screen
     * @return list<array{key: string, label: string, kind: string, align: string, sortable: bool}>
     */
    public static function columns(Resource $screen): array
    {
        $sortable = $screen->sortable();
        $columns = [];
        foreach ($screen->columns() as $key => $column) {
            [$label, $kind, $align] = is_array($column) ? $column + [1 => 'text', 2 => null] : [$column, 'text', null];
            $columns[] = ['key' => $key, 'label' => $label, 'kind' => $kind, 'align' => $align ?? ($kind === 'money' ? 'right' : 'left'), 'sortable' => isset($sortable[$key])];
        }

        return $columns;
    }
}
