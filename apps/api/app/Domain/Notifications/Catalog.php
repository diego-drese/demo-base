<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Ports\Recipient;
use InvalidArgumentException;

/** Os tipos de notificação de config/notifications.php (ADR-029). */
final class Catalog
{
    /** @return array{label: string, group: string, channels: list<Channel>, critical: bool, audience: list<string>} */
    public static function get(string $type): array
    {
        $type = ((array) config('notifications.types'))[$type] ?? throw new InvalidArgumentException("Tipo de notificação desconhecido: {$type} (declare em config/notifications.php).");

        return [
            'label' => (string) $type['label'],
            'group' => (string) ($type['group'] ?? 'Geral'),
            'channels' => array_values(array_map(static fn (string $channel) => Channel::from($channel), (array) $type['channels'])),
            'critical' => (bool) ($type['critical'] ?? false),
            'audience' => array_values((array) ($type['audience'] ?? ['user'])),
        ];
    }

    /** @return array<string, array{label: string, group: string, channels: list<Channel>, critical: bool, audience: list<string>}> os tipos que esta pessoa pode receber */
    public static function for(Recipient $recipient): array
    {
        $types = [];
        foreach (array_keys((array) config('notifications.types')) as $key) {
            $type = self::get($key);
            if (array_intersect($type['audience'], $recipient->notificationAudiences()) !== []) {
                $types[$key] = $type;
            }
        }

        return $types;
    }
}
