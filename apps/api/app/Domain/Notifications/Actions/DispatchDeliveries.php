<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Actions;

use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Enums\DeliveryStatus;
use App\Domain\Notifications\Mail\NotificationMail;
use App\Domain\Notifications\Models\Delivery;
use App\Domain\Notifications\Models\PushSubscription;
use App\Domain\Notifications\Ports\PushSender;
use App\Domain\System\Ports\Branding;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Entrega o que está na vez (ADR-029): e-mail e push. Roda pela fila (logo depois de notificar) e pelo agendador, a
 * cada minuto (`notifications:send`), então os alertas chegam mesmo com a fila parada. É o "worker" das notificações:
 * por isso manda o e-mail direto, sem fila (o MailIsQueuedTest deixa só este arquivo).
 * Falhou: tenta de novo em 5, 10 minutos; na terceira, desiste. Aparelho que desistiu do push: a inscrição sai.
 */
final class DispatchDeliveries
{
    public function __construct(private readonly PushSender $push, private readonly Branding $brand) {}

    public function __invoke(int $limit = 200): int
    {
        // Um de cada vez: a fila e o agendador não entregam a mesma coisa duas vezes.
        return (int) Cache::lock('notifications:dispatch', 120)->get(function () use ($limit): int {
            $due = Delivery::query()->with('notification')->where('status', DeliveryStatus::Pending)
                ->where('next_attempt_at', '<=', now())->orderBy('next_attempt_at')->limit($limit)->get();
            foreach ($due as $delivery) {
                $this->deliver($delivery);
            }

            return $due->count();
        });
    }

    private function deliver(Delivery $delivery): void
    {
        $notification = $delivery->notification;
        try {
            $error = match ($delivery->channel) {
                Channel::Email => $this->email($delivery),
                Channel::Push => $this->pushTo($notification->recipient_type, $notification->recipient_id, [
                    'title' => $notification->title,
                    'body' => $notification->body,
                    'url' => $notification->url ?? '/notificacoes',
                    'tag' => $notification->type.':'.$notification->id,
                ]),
                Channel::InApp => null,
            };
        } catch (Throwable $e) {
            report($e);
            $error = mb_substr($e->getMessage(), 0, 300);
        }

        $attempts = $delivery->attempts + 1;
        if ($error === null) {
            $delivery->forceFill(['status' => DeliveryStatus::Sent, 'attempts' => $attempts, 'sent_at' => now(), 'next_attempt_at' => null, 'last_error' => null])->save();

            return;
        }
        $giveUp = $attempts >= (int) config('notifications.max_attempts', 3);
        $delivery->forceFill([
            'status' => $giveUp ? DeliveryStatus::Failed : DeliveryStatus::Pending,
            'attempts' => $attempts,
            'next_attempt_at' => $giveUp ? null : now()->addMinutes(5 * $attempts),
            'last_error' => mb_substr($error, 0, 500),
        ])->save();
    }

    private function email(Delivery $delivery): ?string
    {
        $notification = $delivery->notification;
        Mail::to((string) $delivery->to_address)->send(new NotificationMail(
            $notification->title,
            $notification->body,
            $notification->url === null ? null : self::absolute($notification->url, $notification->recipient_type),
            (string) ($notification->data['action_label'] ?? 'Abrir'),
            $this->brand->name(),
        ));

        return null;
    }

    /** @param array{title: string, body: ?string, url: ?string, tag: string} $payload */
    private function pushTo(string $type, int $id, array $payload): ?string
    {
        $subscriptions = PushSubscription::query()->where('recipient_type', $type)->where('recipient_id', $id)->get();
        if ($subscriptions->isEmpty()) {
            return null; // tirou o push de todos os aparelhos depois de notificar: nada a fazer
        }
        $errors = [];
        foreach ($subscriptions as $subscription) {
            $result = $this->push->send($subscription, $payload);
            if ($result === 'sent') {
                $subscription->forceFill(['last_used_at' => now()])->save();
            } elseif ($result === 'expired') {
                $subscription->delete();
            } else {
                $errors[] = $result;
            }
        }

        // Basta um aparelho receber.
        return count($errors) === $subscriptions->count() ? implode('; ', $errors) : null;
    }

    /** Endereço completo para o e-mail: no app da equipe ou no portal, conforme quem recebe. */
    private static function absolute(string $url, string $recipientType): string
    {
        if (preg_match('#^https?://#', $url) === 1) {
            return $url;
        }
        $base = $recipientType === 'portal_user' ? config('app.portal_url') : config('app.frontend_url');

        return rtrim((string) $base, '/').'/'.ltrim($url, '/');
    }
}
