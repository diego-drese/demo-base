<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Uma sessão aberta num aparelho (base: seadv2). Vale até expires_at, a não ser que seja encerrada antes (pela pessoa,
 * pelo administrador, por troca de senha, por desativação ou pelo "Não fui eu").
 *
 * @property int $id
 * @property string $user_type
 * @property int $user_id
 * @property string $device_id
 * @property string $device_label
 * @property ?string $ip
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $last_seen_at
 * @property CarbonImmutable $expires_at
 * @property ?CarbonImmutable $revoked_at
 * @property ?string $revoked_reason
 */
final class DeviceSession extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
