<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Terms;

use App\Domain\Identity\Models\User;
use App\Domain\Terms\Fronts;
use App\Domain\Terms\Models\TermAcceptance;
use App\Domain\Terms\Models\TermDocument;
use App\Http\Panel\Filter;
use App\Http\Panel\Resource;
use App\Support\Time\LocalTime;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Aceites dos termos (ADR-030): a prova de quem aceitou qual versão, quando, de qual IP e aparelho. Só leitura, com
 * exportar (CSV/Excel). Abre filtrada pelo "Ver aceites" da ficha do documento.
 *
 * @extends resource<TermAcceptance>
 */
final class TermAcceptancesScreen extends Resource
{
    public static function key(): string
    {
        return 'termos-aceites';
    }

    public static function path(): string
    {
        return '/plataforma/termos/aceites';
    }

    public static function label(): string
    {
        return 'Aceites dos termos';
    }

    public static function icon(): string
    {
        return 'check';
    }

    public static function menuGroup(): string
    {
        return 'Termos e políticas';
    }

    public static function menuLabel(): string
    {
        return 'Aceites';
    }

    public static function menuOrder(): int
    {
        return 20;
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
        return TermAcceptance::query()
            ->join('term_documents', 'term_documents.id', '=', 'term_acceptances.document_id')
            ->join('term_versions', 'term_versions.id', '=', 'term_acceptances.version_id')
            ->select('term_acceptances.*', 'term_documents.name as document_name', 'term_versions.number as version_number');
    }

    public function columns(): array
    {
        return [
            'accepted_at' => ['Quando', 'datetime'],
            'person' => ['Quem', 'strong'],
            'front' => ['Front', 'badge'],
            'document' => 'Documento',
            'ip' => ['IP', 'muted'],
            'device' => ['Aparelho', 'muted'],
        ];
    }

    public function row(Model $record): array
    {
        return [
            'accepted_at' => self::dateTime($record->accepted_at),
            'person' => ['text' => $record->account_name, 'sub' => $record->account_email],
            'front' => self::badge(Fronts::label($record->front)),
            'document' => ['text' => $record->document_name, 'sub' => 'Versão '.$record->version_number],
            'ip' => $record->ip ?? '—',
            'device' => $record->device ?? '—',
        ];
    }

    public function title(Model $record): string
    {
        return $record->account_name.' · '.$record->document_name;
    }

    public function subtitle(Model $record): ?string
    {
        return 'Versão '.$record->version_number.' · '.app(LocalTime::class)->format($record->accepted_at, 'd/m/Y H:i:s');
    }

    public function filters(): array
    {
        return [
            Filter::select('documento', 'Documento', TermDocument::query()->orderBy('name')->pluck('name', 'id')->mapWithKeys(static fn ($name, $id) => [(string) $id => (string) $name])->all(),
                static fn (Builder $query, string $id) => $query->where('term_acceptances.document_id', $id)),
            Filter::select('front', 'Front', array_map(static fn (array $front) => $front['label'], Fronts::all()),
                static fn (Builder $query, string $front) => $query->where('term_acceptances.front', $front)),
            Filter::dateRange('periodo', 'Quando', 'term_acceptances.accepted_at'),
            Filter::hidden('versao', static fn (Builder $query, string $number) => $query->where('term_versions.number', $number)),
        ];
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('term_acceptances.account_name', 'like', "%{$term}%")
            ->orWhere('term_acceptances.account_email', 'like', "%{$term}%")
            ->orWhere('term_acceptances.ip', 'like', "{$term}%"));
    }

    public function sortable(): array
    {
        return ['accepted_at' => 'term_acceptances.accepted_at'];
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderByDesc('term_acceptances.accepted_at')->orderByDesc('term_acceptances.id');
    }

    public function detail(Model $record, User $user): array
    {
        return [[
            'title' => 'Prova do aceite',
            'items' => [
                self::item('Quem', $record->account_name),
                self::item('E-mail', $record->account_email, copy: true),
                self::item('Front', Fronts::label($record->front)),
                self::item('Documento', $record->document_name),
                self::item('Versão', $record->version_number),
                self::item('Quando', self::dateTime($record->accepted_at), 'datetime'),
                self::item('IP', $record->ip),
                self::item('Aparelho', $record->device),
                self::item('Navegador', $record->user_agent),
            ],
        ]];
    }
}
