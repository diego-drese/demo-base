<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Models;

use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Enums\DeliveryStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Um envio de uma notificação por e-mail ou push, com as tentativas (ADR-029).
 *
 * @property int $id
 * @property int $notification_id
 * @property Channel $channel
 * @property DeliveryStatus $status
 * @property ?string $to_address
 * @property int $attempts
 * @property ?CarbonImmutable $next_attempt_at
 * @property ?CarbonImmutable $sent_at
 * @property ?string $last_error
 * @property-read Notification $notification
 */
final class Delivery extends Model
{
    protected $table = 'notification_deliveries';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['channel' => Channel::class, 'status' => DeliveryStatus::class, 'next_attempt_at' => 'immutable_datetime', 'sent_at' => 'immutable_datetime', 'attempts' => 'integer'];
    }

    /** @return BelongsTo<Notification, $this> */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }
}
