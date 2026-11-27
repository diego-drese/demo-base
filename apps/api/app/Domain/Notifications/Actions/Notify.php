<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Notifications\Catalog;
use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Enums\DeliveryStatus;
use App\Domain\Notifications\Jobs\DispatchDeliveriesJob;
use App\Domain\Notifications\Models\Delivery;
use App\Domain\Notifications\Models\Notification;
use App\Domain\Notifications\Models\PushSubscription;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Notifications\Ports\PushSender;
use App\Domain\Notifications\Preferences;
use App\Domain\Notifications\SendWindow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Manda uma notificação (ADR-029; base: Notify do seadv2). Para cada pessoa:
 * - aparece no sino na hora;
 * - e-mail e push viram entregas: na hora se o tipo é crítico, senão no próximo horário comercial;
 * - canal que a pessoa desligou, sem e-mail ou sem aparelho com push: a entrega fica como "pulada".
 * Quem entrega é o DispatchDeliveries: pela fila logo depois e, se a fila estiver parada, pelo agendador a cada minuto.
 */
final class Notify implements Notifier
{
    public function __construct(private readonly Preferences $preferences, private readonly SendWindow $window, private readonly PushSender $push) {}

    public function notify(string $type, iterable $recipients, string $title, ?string $body = null, ?string $url = null, array $data = [], ?array $channels = null): int
    {
        $definition = Catalog::get($type);
        if ($channels !== null) {
            $definition['channels'] = array_values(array_filter(array_map(static fn (string $channel) => Channel::tryFrom($channel), $channels)));
        }
        $when = $definition['critical'] ? CarbonImmutable::now() : $this->window->nextOpening();
        $count = 0;

        DB::transaction(function () use ($type, $recipients, $title, $body, $url, $data, $definition, $when, &$count): void {
            foreach ($recipients as $recipient) {
                if (! $recipient->canReceiveNotifications() || array_intersect($definition['audience'], $recipient->notificationAudiences()) === []) {
                    continue;
                }
                $notification = Notification::query()->create([
                    'recipient_type' => $recipient->accountType(),
                    'recipient_id' => $recipient->getAuthIdentifier(),
                    'type' => $type,
                    'title' => mb_substr($title, 0, 200),
                    'body' => $body,
                    'url' => $url,
                    'data' => $data === [] ? null : $data,
                    'critical' => $definition['critical'],
                    'created_at' => CarbonImmutable::now(),
                ]);

                foreach ($definition['channels'] as $channel) {
                    if ($channel === Channel::InApp) {
                        continue;
                    }
                    $reason = match (true) {
                        ! $this->preferences->enabled($recipient, $type, $channel) => 'Desligado pela pessoa.',
                        $channel === Channel::Email && ! $recipient->notificationEmail() => 'Sem e-mail.',
                        $channel === Channel::Push && ! $this->push->enabled() => 'Push desligado na instalação (sem chaves VAPID).',
                        $channel === Channel::Push && ! PushSubscription::query()->where('recipient_type', $recipient->accountType())->where('recipient_id', $recipient->getAuthIdentifier())->exists() => 'Nenhum aparelho com push ligado.',
                        default => null,
                    };
                    Delivery::query()->create([
                        'notification_id' => $notification->id,
                        'channel' => $channel,
                        'status' => $reason === null ? DeliveryStatus::Pending : DeliveryStatus::Skipped,
                        'to_address' => $channel === Channel::Email ? $recipient->notificationEmail() : null,
                        'next_attempt_at' => $reason === null ? $when : null,
                        'last_error' => $reason,
                    ]);
                }
                $count++;
            }
        });

        if ($count > 0) {
            DispatchDeliveriesJob::dispatch()->afterCommit();
        }

        return $count;
    }

    public function channels(): array
    {
        $channels = [Channel::Email->value => Channel::Email->label()];
        if ($this->push->enabled()) {
            $channels[Channel::Push->value] = Channel::Push->label();
        }

        return $channels;
    }
}
