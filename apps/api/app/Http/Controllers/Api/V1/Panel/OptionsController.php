<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Panel;

use App\Domain\Identity\Models\User;
use App\Http\Options\OptionSource;
use App\Http\Panel\Screens;
use App\Support\Cache\AppCache;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * As opções do UiSelect2 (ADR-012/015). Duas perguntas:
 *   ?q=porto&limit=10&states[]=RS → até 10 que batem, e o total que existe ("mostrando 10 de 497");
 *   ?ids[]=1&ids[]=7&states[]=RS  → o nome dos já escolhidos que ainda valem com estes parâmetros.
 */
final class OptionsController
{
    public const int MAX = 50;

    public function __invoke(Request $request, string $source): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $options = Screens::options($source);
        abort_if($options === null, 404);
        $permission = $options->permission();
        abort_unless($permission === null || $user->can($permission), 403, 'Você não tem acesso a esta lista.');

        $rules = [
            'q' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX],
            'ids' => ['nullable', 'array', 'max:'.self::MAX],
            'ids.*' => ['string', 'max:64'],
        ];
        foreach ($options->params() as $param) {
            $rules[$param] = ['nullable', 'array', 'max:100'];
            $rules[$param.'.*'] = ['string', 'max:64'];
        }
        $input = $request->validate($rules);

        $params = [];
        foreach ($options->params() as $param) {
            $params[$param] = array_values($input[$param] ?? []);
        }
        $group = $options->cacheGroup();
        $answer = fn (): array => $this->answer($options, $options->query($user, $params), $input);

        return response()->json($group === null ? $answer() : AppCache::remember($group, 'options:'.$source.':'.md5((string) json_encode([$params, $input])), $answer));
    }

    /**
     * @param  OptionSource<Model>  $options
     * @param  Builder<Model>  $query
     * @param  array<string, mixed>  $input
     * @return array{items: mixed, total: int}
     */
    private function answer(OptionSource $options, Builder $query, array $input): array
    {
        if (isset($input['ids'])) {
            $items = $options->order($query->whereKey($input['ids']))->get()->map(fn (Model $record) => $options->option($record))->values();

            return ['items' => $items->all(), 'total' => $items->count()];
        }

        $term = trim((string) ($input['q'] ?? ''));
        if ($term !== '') {
            $query = $options->search($query, $term);
        }
        $total = (clone $query)->count();
        $items = $options->order($query)->limit((int) ($input['limit'] ?? 10))->get()->map(fn (Model $record) => $options->option($record))->values();

        return ['items' => $items->all(), 'total' => $total];
    }
}
