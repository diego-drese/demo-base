<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Terms;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Terms\Actions\AcceptVersion;
use App\Domain\Terms\Fronts;
use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Models\TermVersion;
use App\Domain\Terms\Ports\PendingTerms;
use App\Domain\Terms\TermsText;
use App\Http\Controllers\Api\V1\Identity\AccountType;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Central de termos (ADR-030), para qualquer front (web, portal, um app no futuro):
 * - públicas (sem login): os documentos em vigor do front, a versão em vigor e as anteriores;
 * - de quem está logado: o que falta aceitar e o aceite.
 * As rotas do portal são as mesmas debaixo de /portal (AccountType vê o "portal." do nome). O front vem do cabeçalho
 * X-Front (Fronts::of).
 */
final class TermsController
{
    /** Os documentos publicados deste front. */
    public function index(Request $request): JsonResponse
    {
        $documents = TermDocument::query()->with('currentVersion')->whereNotNull('current_version_id')
            ->whereIn('audience', Fronts::reaching(self::front($request)))->orderBy('name')->get();

        return response()->json(['data' => $documents->map(static fn (TermDocument $document) => [
            'slug' => $document->slug,
            'name' => $document->name,
            'description' => $document->description,
            'mandatory' => $document->mandatory,
            'number' => $document->currentVersion?->number,
            'published_at' => $document->currentVersion?->published_at?->toIso8601String(),
        ])->values()]);
    }

    /** Um documento: a versão em vigor (ou a pedida) e a lista das versões, para comparar. */
    public function show(Request $request, string $slug, ?int $number = null): JsonResponse
    {
        $document = TermDocument::query()->where('slug', $slug)->whereNotNull('current_version_id')
            ->whereIn('audience', Fronts::reaching(self::front($request)))->first();
        abort_if($document === null, 404, 'Documento não encontrado.');

        $versions = $document->versions()->whereNotNull('number')->orderByDesc('number')->get();
        $version = $number === null ? $versions->firstWhere('id', $document->current_version_id) : $versions->firstWhere('number', $number);
        abort_if($version === null, 404, 'Versão não encontrada.');

        return response()->json(['data' => [
            'slug' => $document->slug,
            'name' => $document->name,
            'description' => $document->description,
            'mandatory' => $document->mandatory,
            'current' => $document->current_version_id === $version->id,
            'version' => self::version($version, withBody: true),
            'versions' => $versions->map(static fn (TermVersion $one) => self::version($one))->values(),
        ]]);
    }

    /** O que a pessoa logada ainda precisa aceitar, com o texto. */
    public function pending(Request $request, PendingTerms $terms): JsonResponse
    {
        $user = AccountType::user($request);
        abort_if($user === null, 401);
        $pending = $terms->pending(self::front($request), $user->accountType(), (int) $user->getAuthIdentifier());
        $bodies = TermVersion::query()->whereKey(array_column($pending, 'version_id'))->pluck('body', 'id');

        return response()->json(['data' => array_map(static fn (array $term) => [...$term, 'body' => TermsText::html((string) ($bodies[$term['version_id']] ?? '')), 'markdown' => $bodies[$term['version_id']] ?? ''], $pending)]);
    }

    public function accept(Request $request, int $version, AcceptVersion $accept): JsonResponse
    {
        $user = AccountType::user($request);
        abort_if($user === null, 401);
        $found = TermVersion::query()->with('document')->find($version);
        abort_if($found === null, 404, 'Versão não encontrada.');

        try {
            $accept($found, self::front($request), [
                'type' => $user->accountType(),
                'id' => (int) $user->getAuthIdentifier(),
                'name' => $user->name,
                'email' => $user->email,
            ], [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'device' => DeviceSessions::label((string) $request->userAgent()),
            ]);
        } catch (DomainException $refusal) {
            return response()->json(['message' => $refusal->getMessage()], 422);
        }

        return response()->json(['data' => ['accepted' => true]]);
    }

    private static function front(Request $request): string
    {
        return Fronts::of($request, AccountType::of($request));
    }

    /** @return array<string, mixed> */
    private static function version(TermVersion $version, bool $withBody = false): array
    {
        return [
            'number' => $version->number,
            'summary' => $version->summary,
            'published_at' => $version->published_at?->toIso8601String(),
            // `body` é o HTML pronto para mostrar; `markdown`, o texto original (para um app que renderiza o próprio).
            ...($withBody ? ['body' => TermsText::html($version->body), 'markdown' => $version->body] : []),
        ];
    }
}
