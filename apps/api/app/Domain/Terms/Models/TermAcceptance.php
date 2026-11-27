<?php

declare(strict_types=1);

namespace App\Domain\Terms\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * A prova de um aceite (ADR-030): quem (tipo + id, com o nome e o e-mail daquele momento), qual versão, quando, de qual
 * IP e aparelho. Não muda e não se apaga.
 *
 * @property int $id
 * @property int $document_id
 * @property int $version_id
 * @property ?string $front o app de onde aceitou (config/terms.php)
 * @property string $account_type
 * @property int $account_id
 * @property string $account_name
 * @property ?string $account_email
 * @property CarbonImmutable $accepted_at
 * @property ?string $ip
 * @property ?string $user_agent
 * @property ?string $device
 * @property-read TermDocument $document
 * @property-read TermVersion $version
 */
final class TermAcceptance extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        self::updating(static fn () => throw new LogicException('Um aceite não muda.'));
        self::deleting(static fn () => throw new LogicException('Um aceite não se apaga.'));
    }

    protected function casts(): array
    {
        return ['accepted_at' => 'immutable_datetime', 'account_id' => 'integer', 'version_id' => 'integer', 'document_id' => 'integer'];
    }

    /** @return BelongsTo<TermDocument, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(TermDocument::class, 'document_id');
    }

    /** @return BelongsTo<TermVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(TermVersion::class, 'version_id');
    }
}
