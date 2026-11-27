<?php

declare(strict_types=1);

namespace App\Domain\Terms;

use App\Domain\Terms\Enums\Audience;
use App\Domain\Terms\Models\TermAcceptance;
use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Ports\PendingTerms;
use Illuminate\Support\Facades\Cache;

/**
 * As versões em vigor de cada front, guardadas no cache até a próxima publicação (ADR-030). Conferir se alguém tem
 * termo pendente custa uma consulta pequena, e só quando algo foi publicado depois da última conferência da sessão.
 */
final class CurrentTerms implements PendingTerms
{
    private const string CACHE = 'terms.current.';

    /**
     * Os documentos publicados que valem para este front, com a versão em vigor.
     *
     * @return list<array{document_id: int, version_id: int, slug: string, name: string, mandatory: bool, number: int, summary: ?string, published_at: string}>
     */
    public function current(string $accountType): array
    {
        return Cache::rememberForever(self::CACHE.$accountType, static fn (): array => TermDocument::query()
            ->with('currentVersion')
            ->whereNotNull('current_version_id')
            ->whereIn('audience', Audience::reaching($accountType))
            ->orderBy('name')
            ->get()
            ->map(static fn (TermDocument $document): array => [
                'document_id' => $document->id,
                'version_id' => (int) $document->current_version_id,
                'slug' => $document->slug,
                'name' => $document->name,
                'mandatory' => $document->mandatory,
                'number' => (int) $document->currentVersion?->number,
                'summary' => $document->currentVersion?->summary,
                'published_at' => (string) $document->currentVersion?->published_at?->toIso8601String(),
            ])
            ->values()
            ->all());
    }

    /** Publicou, mudou o front ou o "obrigatório": todos conferem de novo. */
    public static function forget(): void
    {
        foreach (Audience::All->accountTypes() as $type) {
            Cache::forget(self::CACHE.$type);
        }
    }

    public function pending(string $accountType, int $accountId): array
    {
        $mandatory = array_values(array_filter($this->current($accountType), static fn (array $term) => $term['mandatory']));
        if ($mandatory === []) {
            return [];
        }
        $accepted = TermAcceptance::query()
            ->where('account_type', $accountType)
            ->where('account_id', $accountId)
            ->whereIn('version_id', array_column($mandatory, 'version_id'))
            ->pluck('version_id')
            ->all();

        return array_values(array_map(
            static function (array $term): array {
                unset($term['mandatory']);

                return $term;
            },
            array_filter($mandatory, static fn (array $term) => ! in_array($term['version_id'], $accepted, true)),
        ));
    }

    public function signature(string $accountType): string
    {
        $ids = array_column(array_filter($this->current($accountType), static fn (array $term) => $term['mandatory']), 'version_id');
        sort($ids);

        return implode(',', $ids);
    }
}
