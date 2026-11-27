<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Example;

use App\Domain\Example\Actions\SaveContact;
use App\Domain\Example\Enums\ContactKind;
use App\Domain\Example\Models\Contact;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Field;
use App\Http\Panel\Filter;
use App\Http\Panel\Resource;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Contatos (EXEMPLO, ADR-026): uma tela Resource com todos os tipos de campo (máscara, CEP, select2 dependente,
 * múltiplo, moeda, data, editor, arquivo), pílulas, filtros, busca, exportar, ficha com histórico e exclusão.
 * Copie esta classe para começar a sua. A regra está em app/Domain/Example/Actions/SaveContact.
 *
 * @extends resource<Contact>
 */
final class ContactsScreen extends Resource
{
    public static function key(): string
    {
        return 'contatos';
    }

    public static function path(): string
    {
        return '/cadastros/contatos';
    }

    public static function label(): string
    {
        return 'Contatos';
    }

    public static function icon(): string
    {
        return 'contact';
    }

    public static function menuOrder(): int
    {
        return 10;
    }

    public function permission(): string
    {
        return 'example.contacts.view';
    }

    public function managePermission(): ?string
    {
        return 'example.contacts.manage';
    }

    /** Junta a sigla do estado e o nome da cidade (tabelas do módulo Territory) para a lista e a busca. */
    public function query(User $user): Builder
    {
        return Contact::query()
            ->leftJoin('cities', 'cities.id', '=', 'contacts.city_id')
            ->leftJoin('states', 'states.id', '=', 'contacts.state_id')
            ->select('contacts.*', 'cities.name as city_name', 'states.uf as state_uf');
    }

    public function columns(): array
    {
        return [
            'name' => ['Nome', 'strong'],
            'kind' => ['Tipo', 'badge'],
            'place' => 'Cidade',
            'credit_limit_cents' => ['Limite', 'money'],
            'created_at' => ['Cadastrado em', 'date'],
        ];
    }

    public function row(Model $record): array
    {
        return [
            'name' => ['text' => $record->name, 'sub' => $record->email],
            'kind' => self::badge($record->kind->label(), $record->kind === ContactKind::Company ? 'info' : 'neutral'),
            'place' => $record->city_name === null ? '—' : $record->city_name.' · '.$record->state_uf,
            'credit_limit_cents' => $record->credit_limit_cents,
            'created_at' => self::date($record->created_at),
        ];
    }

    public function title(Model $record): string
    {
        return $record->name;
    }

    public function subtitle(Model $record): ?string
    {
        return $record->kind->label().($record->city_name ? ' · '.$record->city_name.' · '.$record->state_uf : '');
    }

    public function situations(): array
    {
        return [
            'todos' => ['Todos', static fn (Builder $query) => $query],
            'pessoas' => ['Pessoas', static fn (Builder $query) => $query->where('contacts.kind', ContactKind::Person->value)],
            'empresas' => ['Empresas', static fn (Builder $query) => $query->where('contacts.kind', ContactKind::Company->value)],
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select2('estado', 'Estado', 'states', static fn (Builder $query, string $id) => $query->where('contacts.state_id', $id)),
            Filter::select('etiqueta', 'Etiqueta', Contact::TAGS, static fn (Builder $query, string $tag) => $query->whereJsonContains('contacts.tags', $tag)),
            Filter::dateRange('cadastro', 'Cadastrado em', 'contacts.created_at'),
        ];
    }

    public function search(Builder $query, string $term): Builder
    {
        $digits = preg_replace('/\D/', '', $term) ?? '';

        return $query->where(function (Builder $inner) use ($term, $digits): void {
            $inner->where('contacts.name', 'like', "%{$term}%")->orWhere('contacts.email', 'like', "%{$term}%");
            if (strlen($digits) >= 3) {
                $inner->orWhere('contacts.document', 'like', "{$digits}%")->orWhere('contacts.phone', 'like', "%{$digits}%");
            }
        });
    }

    public function sortable(): array
    {
        return ['name' => 'contacts.name', 'credit_limit_cents' => 'contacts.credit_limit_cents', 'created_at' => 'contacts.created_at'];
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderBy('contacts.name');
    }

    public function detail(Model $record, User $user): array
    {
        return [
            ['title' => 'Dados', 'items' => [
                self::item('Foto', $record->photo_path === null ? null : '/api/v1/example/contacts/'.$record->id.'/photo?v='.$record->updated_at?->getTimestamp(), 'image'),
                self::item('Tipo', $record->kind->label()),
                self::item($record->kind === ContactKind::Person ? 'CPF' : 'CNPJ', self::document($record->document), copy: true),
                self::item('E-mail', $record->email, copy: true),
                self::item('Telefone', self::phone($record->phone)),
                self::item($record->kind === ContactKind::Person ? 'Nascimento' : 'Fundação', self::date($record->born_on), 'date'),
                self::item('Etiquetas', implode(', ', array_map(static fn ($tag) => Contact::TAGS[$tag] ?? $tag, $record->tags)) ?: null),
                self::item('Limite de crédito', $record->credit_limit_cents, 'money'),
            ]],
            ['title' => 'Endereço', 'items' => [
                self::item('CEP', $record->postal_code === null ? null : substr($record->postal_code, 0, 5).'-'.substr($record->postal_code, 5)),
                self::item('Rua', $record->street),
                self::item('Bairro', $record->district),
                self::item('Cidade', $record->city_name === null ? null : $record->city_name.' · '.$record->state_uf),
            ]],
            ['title' => 'Observações', 'items' => [self::item('Texto', $record->notes === null ? null : trim(strip_tags(str_replace(['</p>', '<br>', '</li>'], "\n", $record->notes))), 'multiline')]],
        ];
    }

    public function form(User $user, ?Model $record): array
    {
        return array_values(array_filter([
            Field::enum('kind', 'Tipo', ContactKind::class)->required()->default(ContactKind::Person->value)->width('small'),
            Field::text('name', 'Nome')->required()->width('half'),
            Field::masked('document', 'CPF ou CNPJ', 'cpf_cnpj')->width('small'),
            Field::email('email', 'E-mail')->width('half'),
            Field::masked('phone', 'Telefone', 'phone')->width('small'),
            Field::date('born_on', 'Nascimento ou fundação')->width('small'),
            Field::masked('postal_code', 'CEP', 'cep')->postalCode()->width('small')->help('Preenche rua, bairro, estado e cidade.'),
            Field::text('street', 'Rua')->address('street')->width('half'),
            Field::text('district', 'Bairro', 120)->address('district')->width('small'),
            Field::select2('state_id', 'Estado', 'states')->address('stateId')->width('small'),
            Field::select2('city_id', 'Cidade', 'cities')->dependsOn('state_id', 'states')->address('cityId')->width('half'),
            Field::select('tags', 'Etiquetas', Contact::TAGS)->multiple()->width('half'),
            Field::money('credit_limit_cents', 'Limite de crédito')->width('small'),
            Field::richtext('notes', 'Observações'),
            Field::file('photo', 'Foto', 'image/jpeg,image/png,image/webp', 5120)->help('JPG, PNG ou WEBP, até 5 MB.'),
            $record?->photo_path === null ? null : Field::boolean('remove_photo', 'Tirar a foto atual'),
        ]));
    }

    public function formValues(User $user, Model $record): array
    {
        return [
            ...$record->only(['name', 'document', 'email', 'phone', 'postal_code', 'street', 'district', 'state_id', 'city_id', 'tags', 'credit_limit_cents', 'notes']),
            'kind' => $record->kind->value,
            'born_on' => $record->born_on?->toDateString(),
            'photo' => null,
            'remove_photo' => false,
        ];
    }

    public function create(User $user, array $data): Model
    {
        return app(SaveContact::class)(null, $data);
    }

    public function update(User $user, Model $record, array $data): void
    {
        app(SaveContact::class)(Contact::query()->findOrFail($record->getKey()), $data);
    }

    public function deletable(User $user, Model $record): bool
    {
        return true;
    }

    private static function document(?string $digits): ?string
    {
        return match (strlen((string) $digits)) {
            11 => vsprintf('%s.%s.%s-%s', [substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6, 3), substr($digits, 9)]),
            14 => vsprintf('%s.%s.%s/%s-%s', [substr($digits, 0, 2), substr($digits, 2, 3), substr($digits, 5, 3), substr($digits, 8, 4), substr($digits, 12)]),
            default => $digits,
        };
    }

    private static function phone(?string $digits): ?string
    {
        return $digits === null ? null : '('.substr($digits, 0, 2).') '.substr($digits, 2, -4).'-'.substr($digits, -4);
    }
}
