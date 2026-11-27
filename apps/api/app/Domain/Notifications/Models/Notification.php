<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Models;

use App\Support\Cache\AppCache;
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
    /** Quantas a pessoa ainda não leu, do cache (o sino pergunta a cada 30 s; grupo "notificacoes", ADR-035). */
    public static function unreadCount(string $type, int|string $id): int
    {
        return (int) AppCache::remember('notificacoes', "unread:{$type}:{$id}", static fn (): int => self::query()->of($type, $id)->whereNull('read_at')->count());
    }

    /** Chegou, foi lida ou saiu uma notificação da pessoa: o número do sino é contado de novo. */
    public static function forgetUnread(string $type, int|string $id): void
    {
        AppCache::forget('notificacoes', "unread:{$type}:{$id}");
    }

    protected static function booted(): void
    {
        self::created(static fn (self $notification) => self::forgetUnread($notification->recipient_type, $notification->recipient_id));
        self::updated(static fn (self $notification) => self::forgetUnread($notification->recipient_type, $notification->recipient_id));
        self::deleted(static fn (self $notification) => self::forgetUnread($notification->recipient_type, $notification->recipient_id));
    }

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
