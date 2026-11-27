<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Terms;

use App\Domain\Identity\Models\User;
use App\Domain\Identity\Ports\People;
use App\Domain\Terms\Acceptors;
use App\Domain\Terms\Actions\SaveDocument;
use App\Domain\Terms\Fronts;
use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Models\TermVersion;
use App\Http\Panel\Field;
use App\Http\Panel\Resource;
use App\Http\Panel\Resources\Terms\Actions\DiscardDraftAction;
use App\Http\Panel\Resources\Terms\Actions\EditDraft;
use App\Http\Panel\Resources\Terms\Actions\PublishDraft;
use App\Http\Panel\Resources\Terms\Actions\ViewAcceptances;
use App\Support\Time\LocalTime;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Termos e políticas (ADR-030), na área da plataforma (super administrador). Cada documento vale para um front e tem
 * versões: o rascunho se edita; publicar congela, pede o aceite de novo e avisa quem aceitou a anterior.
 *
 * @extends resource<TermDocument>
 */
final class TermsScreen extends Resource
{
    public function __construct(private readonly Acceptors $acceptors, private readonly People $people) {}

    public static function key(): string
    {
        return 'termos';
    }

    public static function path(): string
    {
        return '/plataforma/termos';
    }

    public static function label(): string
    {
        return 'Termos e políticas';
    }

    public static function icon(): string
    {
        return 'file';
    }

    public static function menuGroup(): string
    {
        return 'Termos e políticas';
    }

    public static function menuLabel(): string
    {
        return 'Documentos';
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
        return TermDocument::query();
    }

    public function with(): array
    {
        return ['currentVersion', 'draft'];
    }

    public function columns(): array
    {
        return [
            'name' => ['Documento', 'strong'],
            'audience' => ['Vale para', 'badge'],
            'mandatory' => ['Aceite', 'badge'],
            'current' => 'Versão em vigor',
            'accepted' => 'Aceites da versão',
        ];
    }

    public function row(Model $record): array
    {
        $current = $record->currentVersion;

        return [
            'name' => ['text' => $record->name, 'sub' => '/termos/'.$record->slug],
            'audience' => self::badge(Fronts::label($record->audience), $record->audience === Fronts::everyone() ? 'info' : 'neutral'),
            'mandatory' => $record->mandatory ? self::badge('Obrigatório', 'warning') : self::badge('Informativo'),
            'current' => $current === null
                ? ['text' => 'Nenhuma', 'sub' => 'Só rascunho']
                : ['text' => 'Versão '.$current->number, 'sub' => app(LocalTime::class)->format($current->published_at, 'd/m/Y').($record->draft !== null ? ' · com rascunho' : '')],
            'accepted' => $current === null ? '—' : $this->acceptedText($record, $current),
        ];
    }

    public function title(Model $record): string
    {
        return $record->name;
    }

    public function subtitle(Model $record): ?string
    {
        return Fronts::label($record->audience).' · '.($record->mandatory ? 'aceite obrigatório' : 'informativo');
    }

    public function situations(): array
    {
        return [
            'todos' => ['Todos', static fn (Builder $query) => $query],
            'publicados' => ['Publicados', static fn (Builder $query) => $query->whereNotNull('current_version_id')],
            'rascunhos' => ['Com rascunho', static fn (Builder $query) => $query->whereHas('draft')],
        ];
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('name', 'like', "%{$term}%")->orWhere('slug', 'like', "%{$term}%"));
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderBy('name');
    }

    public function detail(Model $record, User $user): array
    {
        $current = $record->currentVersion;
        $draft = $record->draft;
        $sections = [[
            'title' => 'Documento',
            'items' => [
                self::item('Vale para', Fronts::label($record->audience)),
                self::item('Aceite', $record->mandatory ? 'Obrigatório: sem aceitar, a pessoa não usa o sistema' : 'Informativo: ninguém precisa aceitar'),
                self::item('Endereço público', '/termos/'.$record->slug, copy: true),
                self::item('Descrição', $record->description),
            ],
        ]];

        if ($current !== null) {
            $sections[] = ['title' => 'Versão em vigor', 'items' => [
                self::item('Versão', $current->number),
                self::item('Publicada em', self::dateTime($current->published_at), 'datetime'),
                self::item('Por', $current->published_by_name),
                self::item('O que mudou', $current->summary, 'multiline'),
                self::item('Aceites', $this->acceptedText($record, $current)),
                self::item('Avisados', $current->notified_count > 0 ? $current->notified_count.' (sino'.self::channelsText($current->notify_channels).')' : null),
                self::item('Ler o texto', '/termos/'.$record->slug, 'external'),
            ]];
        }

        $sections[] = $draft === null
            ? ['title' => 'Rascunho', 'items' => [self::item('Situação', 'Sem rascunho. Use "Editar rascunho" para escrever a próxima versão.')]]
            : ['title' => 'Rascunho', 'items' => [
                self::item('Situação', 'Ainda não vale para ninguém. "Publicar versão" congela e pede o aceite.'),
                self::item('O que mudou', $draft->summary, 'multiline'),
                self::item('Texto (Markdown)', $draft->body, 'multiline'),
                self::item('Atualizado em', self::dateTime($draft->updated_at), 'datetime'),
            ]];

        $versions = $record->versions()->whereNotNull('number')->orderByDesc('number')->get();
        if ($versions->isNotEmpty()) {
            $sections[] = [
                'title' => 'Versões',
                'description' => 'Publicadas não mudam. A página pública mostra todas, para comparar.',
                'table' => [
                    'columns' => ['number' => 'Versão', 'published_at' => ['Publicada em', 'datetime'], 'by' => 'Por', 'summary' => ['O que mudou', 'muted'], 'accepted' => 'Aceites'],
                    'rows' => $versions->map(fn (TermVersion $version) => [
                        'number' => $version->number,
                        'published_at' => self::dateTime($version->published_at),
                        'by' => $version->published_by_name,
                        'summary' => $version->summary ?? '—',
                        'accepted' => $this->acceptors->countOf($version),
                    ])->values()->all(),
                ],
            ];
        }

        return $sections;
    }

    public function actions(): array
    {
        return [new EditDraft, new PublishDraft, new ViewAcceptances, new DiscardDraftAction];
    }

    public function form(User $user, ?Model $record): array
    {
        return [
            Field::text('name', 'Nome', 120)->required()->width('half')->help('Ex.: Termos de uso, Política de privacidade, Contrato do portal.'),
            Field::text('slug', 'Endereço público', 80)->width('half')->help('Fica /termos/<endereço>. Em branco, sai do nome. Não muda depois de publicar.'),
            Field::select('audience', 'Vale para', Fronts::options())->required()->default(Fronts::everyone())->width('half'),
            Field::boolean('mandatory', 'Aceite obrigatório (sem aceitar, a pessoa não usa o sistema)')->default(true),
            Field::textarea('description', 'Descrição', 500),
        ];
    }

    public function formValues(User $user, Model $record): array
    {
        return [...$record->only(['name', 'slug', 'mandatory', 'description']), 'audience' => $record->audience];
    }

    public function create(User $user, array $data): Model
    {
        return app(SaveDocument::class)(null, $data);
    }

    public function update(User $user, Model $record, array $data): void
    {
        app(SaveDocument::class)(TermDocument::query()->findOrFail($record->getKey()), $data);
    }

    /** Só documento que nunca foi publicado (o publicado tem aceites, que são prova). */
    public function deletable(User $user, Model $record): bool
    {
        return ! $record->published();
    }

    public function delete(User $user, Model $record): void
    {
        abort_if($record->published(), 422, 'Documento publicado não se exclui: os aceites são prova.');
        $record->versions()->whereNull('number')->get()->each->delete();
        $record->delete();
    }

    private function acceptedText(TermDocument $document, TermVersion $version): string
    {
        $accepted = $this->acceptors->countOf($version);
        if (! $document->mandatory) {
            return (string) $accepted;
        }
        $total = array_sum(array_map(fn (string $type) => $this->people->countActive($type), Fronts::accountTypes($document->audience)));

        return "{$accepted} de {$total}";
    }

    /** @param  ?list<string>  $channels */
    private static function channelsText(?array $channels): string
    {
        $labels = ['email' => 'e-mail', 'push' => 'push'];
        $names = array_values(array_filter(array_map(static fn (string $channel) => $labels[$channel] ?? null, $channels ?? [])));

        return $names === [] ? '' : ', '.implode(', ', $names);
    }
}
