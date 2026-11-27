<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Um aparelho que aceitou o push (ADR-029): o endereço do serviço de push do navegador e as chaves dele.
 *
 * @property int $id
 * @property string $recipient_type
 * @property int $recipient_id
 * @property string $endpoint
 * @property string $public_key
 * @property string $auth_token
 * @property ?string $device_label
 * @property ?CarbonImmutable $last_used_at
 */
final class PushSubscription extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['public_key', 'auth_token'];

    protected function casts(): array
    {
        return ['last_used_at' => 'immutable_datetime'];
    }
}
