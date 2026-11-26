<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Panel;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\Audited;
use App\Domain\Shared\Audit\AuditLogger;
use App\Http\Panel\Action;
use App\Http\Panel\ActionInput;
use App\Http\Panel\ListQuery;
use App\Http\Panel\Resource;
use App\Http\Panel\Screens;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * A API genérica por trás de toda tela de lista/cadastro (base: rodaro). O que a tela mostra e faz está no Resource;
 * aqui só se aplica a permissão, os filtros da URL e se rodam as ações, transformando a recusa do domínio
 * (DomainException) num 422 legível.
 */
final class ResourceController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        [$user, $screen] = $this->open($request, $resource);
        $list = new ListQuery($screen, $user, $request);
        $perPage = (int) ($request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100']])['per_page'] ?? 25);
        $page = $list->rows()->paginate($perPage);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Model $record) => ['id' => $record->getKey(), ...$screen->row($record)])->all(),
            'meta' => [
                'total' => $page->total(),
                'pages' => $page->lastPage(),
                'page' => $page->currentPage(),
                'columns' => ListQuery::columns($screen),
                'situations' => $list->counts(),
                'situation' => $list->situation,
                'filters' => array_map(static fn ($filter) => $filter->toArray(), array_values(array_filter($screen->filters(), static fn ($filter) => $filter->type !== 'hidden'))),
                'actions' => $this->describe($screen, $user, null),
                'exportable' => $screen->exportable(),
            ],
        ]);
    }

    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        [$user, $screen] = $this->open($request, $resource);
        $record = $screen->query($user)->with($screen->with())->whereKey($id)->firstOrFail();

        return response()->json(['data' => [
            'id' => $record->getKey(),
            'title' => $screen->title($record),
            'subtitle' => $screen->subtitle($record),
            'sections' => $screen->detail($record, $user),
            'actions' => $this->describe($screen, $user, $record),
            // Histórico na ficha: registro auditado e quem vê a auditoria (super administrador, ADR-022).
            'history' => in_array(Audited::class, class_uses_recursive($record), true) && $user->can('system.panel')
                ? ['type' => AuditLogger::typeOf($record), 'id' => (string) $record->getKey()]
                : null,
        ]]);
    }

    public function run(Request $request, string $resource, string $action): JsonResponse
    {
        [$user, $screen] = $this->open($request, $resource);
        $handler = collect($screen->allActions())->first(static fn (Action $one) => $one->key() === $action);
        abort_if($handler === null, 404);

        $ids = $request->validate([
            'ids' => [$handler->standalone ? 'prohibited' : 'required', 'array', $handler->bulk ? 'max:500' : 'max:1'],
            'ids.*' => ['integer'],
        ])['ids'] ?? [];
        $records = $handler->standalone ? collect() : $screen->query($user)->whereKey($ids)->get();
        abort_if(! $handler->standalone && $records->count() !== count(array_unique($ids)), 404);
        // Em lote, a checagem por registro vem logo abaixo, com a mensagem de quais não podem.
        abort_unless($this->allowed($screen, $handler, $user, $handler->bulk ? null : $records->first()), 403, 'Esta ação não está disponível aqui.');

        $blocked = $records->reject(fn (Model $record) => $handler->visible($user, $record));
        if ($blocked->isNotEmpty()) {
            $which = $records->count() > 1
                ? 'algumas das marcadas (nº '.implode(', ', $blocked->modelKeys()).'). Desmarque-as e tente de novo.'
                : 'este registro agora.';

            return response()->json(['message' => 'Esta ação não vale para '.$which], 422);
        }

        $data = ActionInput::validate($request, $user, $handler->fields($user, $handler->bulk ? null : $records->first()));

        try {
            $outcome = DB::transaction(static fn () => $handler->run($user, $records, $data));
        } catch (AuthorizationException|InvalidArgumentException|DomainException $refusal) {
            return response()->json(['message' => $refusal->getMessage() !== '' ? $refusal->getMessage() : 'Você não tem permissão para isso.'], 422);
        }

        return response()->json(['data' => $outcome->toArray()]);
    }

    /**
     * @return array{0: User, 1: resource<Model>}
     */
    private function open(Request $request, string $resource): array
    {
        /** @var User $user */
        $user = $request->user();
        $screen = Screens::resource($resource);
        abort_if($screen === null, 404);
        abort_unless($user->can($screen->permission()), 403, 'Você não tem acesso a esta tela.');

        return [$user, $screen];
    }

    /**
     * @param  resource<Model>  $screen
     * @param  Action<Model>  $action
     */
    private function allowed(Resource $screen, Action $action, User $user, ?Model $record): bool
    {
        $permission = $action->permission() ?? $screen->permission();

        return $user->can($permission) && $action->visible($user, $record);
    }

    /**
     * Ações da ficha (do registro) ou da lista (avulsas e em lote).
     *
     * @param  resource<Model>  $screen
     * @return list<array<string, mixed>>
     */
    private function describe(Resource $screen, User $user, ?Model $record): array
    {
        $described = [];
        foreach ($screen->allActions() as $action) {
            $fits = $record === null ? ($action->standalone || $action->bulk) : ! $action->standalone;
            if ($fits && $this->allowed($screen, $action, $user, $record)) {
                $described[] = [...$action->describe($user, $record), 'scope' => $action->standalone ? 'standalone' : ($record === null ? 'bulk' : 'record')];
            }
        }

        return $described;
    }
}
