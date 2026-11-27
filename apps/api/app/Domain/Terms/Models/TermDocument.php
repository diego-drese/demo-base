<?php

declare(strict_types=1);

namespace App\Domain\Terms\Models;

use App\Domain\Shared\Audit\Audited;
use App\Domain\Terms\Enums\Audience;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Um documento da central de termos (ADR-030): "Termos de uso", "Política de privacidade", "Contrato do portal"...
 * O texto fica nas versões; a em vigor é `current_version_id`. O endereço público é /termos/{slug}.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property Audience $audience
 * @property bool $mandatory
 * @property ?string $description
 * @property ?int $current_version_id
 * @property-read ?TermVersion $currentVersion
 * @property-read ?TermVersion $draft
 * @property CarbonImmutable $created_at
 */
final class TermDocument extends Model
{
    use Audited;

    protected $fillable = ['slug', 'name', 'audience', 'mandatory', 'description'];

    protected array $auditIgnored = ['current_version_id'];

    protected function casts(): array
    {
        return ['audience' => Audience::class, 'mandatory' => 'boolean', 'current_version_id' => 'integer'];
    }

    /** @return HasMany<TermVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(TermVersion::class, 'document_id');
    }

    /** @return BelongsTo<TermVersion, $this> */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(TermVersion::class, 'current_version_id');
    }

    /** O rascunho da próxima versão (no máximo um). @return HasOne<TermVersion, $this> */
    public function draft(): HasOne
    {
        return $this->hasOne(TermVersion::class, 'document_id')->whereNull('number');
    }

    public function published(): bool
    {
        return $this->current_version_id !== null;
    }
}
