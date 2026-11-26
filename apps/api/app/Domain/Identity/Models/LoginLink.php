<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Link de uso único (base: seadv2): primeiro acesso, esqueci a senha e entrar sem senha usam o mesmo, por 15 minutos.
 *
 * @property int $id
 * @property string $user_type
 * @property int $user_id
 * @property string $purpose
 * @property CarbonImmutable $expires_at
 * @property ?CarbonImmutable $used_at
 */
final class LoginLink extends Model
{
    public const string ACCESS = 'access';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'used_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }

    /** @return MorphTo<Model, $this> */
    public function account(): MorphTo
    {
        return $this->morphTo('account', 'user_type', 'user_id');
    }
}
