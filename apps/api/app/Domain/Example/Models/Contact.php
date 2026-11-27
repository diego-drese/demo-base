<?php

declare(strict_types=1);

namespace App\Domain\Example\Models;

use App\Domain\Example\Enums\ContactKind;
use App\Domain\Shared\Audit\Audited;
use App\Domain\Territory\Ports\PlaceNames;
use App\Support\Cache\AppCache;
use Carbon\CarbonImmutable;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Um contato (EXEMPLO, ADR-026). Dinheiro em centavos, documento e telefone só com dígitos, estado e cidade pelo código
 * do IBGE, HTML do editor já limpo. Excluir é lógico (some da lista, fica na auditoria).
 *
 * @property int $id
 * @property ContactKind $kind
 * @property string $name
 * @property ?string $document
 * @property ?string $email
 * @property ?string $phone
 * @property ?string $postal_code
 * @property ?string $street
 * @property ?string $district
 * @property ?int $state_id
 * @property ?int $city_id
 * @property list<string> $tags
 * @property int $credit_limit_cents
 * @property ?string $notes
 * @property ?CarbonImmutable $born_on
 * @property ?string $photo_path
 * @property CarbonImmutable $created_at
 */
final class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use Audited, HasFactory, SoftDeletes;

    /** Etiquetas que a tela oferece. O projeto troca pelas dele. */
    public const array TAGS = ['cliente' => 'Cliente', 'fornecedor' => 'Fornecedor', 'parceiro' => 'Parceiro', 'vip' => 'VIP'];

    protected $fillable = ['kind', 'name', 'document', 'email', 'phone', 'postal_code', 'street', 'district', 'state_id', 'city_id', 'tags', 'credit_limit_cents', 'notes', 'born_on'];

    protected $attributes = ['tags' => '[]', 'credit_limit_cents' => 0];

    protected array $auditIgnored = ['photo_path'];

    protected static function booted(): void
    {
        // Mudou um contato: os números do painel em cache saem (ADR-035).
        self::saved(static fn () => AppCache::forget('paineis'));
        self::deleted(static fn () => AppCache::forget('paineis'));
        self::restored(static fn () => AppCache::forget('paineis'));
    }

    protected function casts(): array
    {
        return [
            'kind' => ContactKind::class,
            'tags' => 'array',
            'credit_limit_cents' => 'integer',
            'state_id' => 'integer',
            'city_id' => 'integer',
            'born_on' => 'immutable_date',
            'created_at' => 'immutable_datetime',
        ];
    }

    /** No histórico: o nome da cidade e a sigla do estado, não os códigos. */
    public function auditValue(string $key, mixed $value): mixed
    {
        return match (true) {
            $value === null => null,
            $key === 'city_id' => app(PlaceNames::class)->city((int) $value) ?? $value,
            $key === 'state_id' => app(PlaceNames::class)->state((int) $value) ?? $value,
            default => $value,
        };
    }

    protected static function newFactory(): ContactFactory
    {
        return ContactFactory::new();
    }
}
