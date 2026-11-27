<?php

declare(strict_types=1);

namespace App\Domain\Terms\Models;

use App\Domain\Shared\Audit\Audited;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Uma versão do texto (ADR-030). `number` nulo = rascunho (editável). Publicada, não muda mais: mudou o texto, nasce
 * outra versão. Só o contador de avisados (`notified_count`) anda depois de publicar.
 *
 * @property int $id
 * @property int $document_id
 * @property ?int $number
 * @property string $body o texto em Markdown (TermsText::html() mostra)
 * @property ?string $summary "o que mudou"
 * @property ?CarbonImmutable $published_at
 * @property ?int $published_by_id
 * @property ?string $published_by_name
 * @property ?list<string> $notify_channels
 * @property int $notified_count
 * @property-read TermDocument $document
 * @property CarbonImmutable $updated_at
 */
final class TermVersion extends Model
{
    use Audited;

    /** O que ainda pode mudar numa versão publicada. */
    private const array MUTABLE_AFTER_PUBLISH = ['notified_count', 'updated_at'];

    protected $fillable = ['document_id', 'body', 'summary'];

    protected array $auditIgnored = ['notified_count', 'body'];

    protected static function booted(): void
    {
        self::updating(static function (self $version): void {
            if ($version->getOriginal('number') !== null && array_diff(array_keys($version->getDirty()), self::MUTABLE_AFTER_PUBLISH) !== []) {
                throw new LogicException('Uma versão publicada não muda: crie uma versão nova.');
            }
        });
        self::deleting(static function (self $version): void {
            if ($version->getOriginal('number') !== null) {
                throw new LogicException('Uma versão publicada não se apaga.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'published_at' => 'immutable_datetime',
            'notify_channels' => 'array',
            'notified_count' => 'integer',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<TermDocument, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(TermDocument::class, 'document_id');
    }

    public function isDraft(): bool
    {
        return $this->number === null;
    }

    public function auditLabel(): string
    {
        return $this->number === null ? 'Rascunho' : 'Versão '.$this->number;
    }
}
