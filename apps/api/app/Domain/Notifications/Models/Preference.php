<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * O que a pessoa mudou do padrão do tipo: canal ligado ou desligado (ADR-029). Sem linha, vale o padrão do catálogo.
 *
 * @property string $recipient_type
 * @property int $recipient_id
 * @property string $type
 * @property string $channel
 * @property bool $enabled
 */
final class Preference extends Model
{
    protected $table = 'notification_preferences';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
