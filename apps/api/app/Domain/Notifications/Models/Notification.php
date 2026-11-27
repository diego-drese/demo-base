<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Uma notificação no sino de alguém (ADR-029). As lidas saem depois de `notifications.retention_days`.
 *
 * @property int $id
 * @property string $recipient_type
 * @property int $recipient_id
 * @property string $type
 * @property string $title
 * @property ?string $body
 * @property ?string $url
 * @property ?array<string, mixed> $data
 * @property bool $critical
 * @property ?CarbonImmutable $read_at
 * @property CarbonImmutable $created_at
 */
final class Notification extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'critical' => 'boolean', 'read_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'recipient_id' => 'integer'];
    }

    /** @return HasMany<Delivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOf(Builder $query, string $type, int|string $id): Builder
    {
        return $query->where('recipient_type', $type)->where('recipient_id', $id);
    }

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return self::query()->whereNotNull('read_at')->where('read_at', '<', now()->subDays(max(1, (int) config('notifications.retention_days'))));
    }
}
