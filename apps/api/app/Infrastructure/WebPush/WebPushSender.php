<?php

declare(strict_types=1);

namespace App\Infrastructure\WebPush;

use App\Domain\Notifications\Models\PushSubscription;
use App\Domain\Notifications\Ports\PushSender;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Push pelo navegador (Web Push com VAPID, pacote minishlink/web-push; o mesmo do seadv2 e do rodaro). Funciona no
 * computador e no celular com o site "instalado". Sem as chaves VAPID no .env, fica desligado.
 */
final class WebPushSender implements PushSender
{
    public function enabled(): bool
    {
        return (string) config('notifications.push.public_key') !== '' && (string) config('notifications.push.private_key') !== '';
    }

    public function publicKey(): ?string
    {
        return $this->enabled() ? (string) config('notifications.push.public_key') : null;
    }

    public function send(PushSubscription $subscription, array $payload): string
    {
        $webPush = new WebPush(['VAPID' => [
            'subject' => (string) config('notifications.push.subject'),
            'publicKey' => (string) config('notifications.push.public_key'),
            'privateKey' => (string) config('notifications.push.private_key'),
        ]], ['TTL' => 86400]);

        $report = $webPush->sendOneNotification(
            Subscription::create(['endpoint' => $subscription->endpoint, 'publicKey' => $subscription->public_key, 'authToken' => $subscription->auth_token]),
            (string) json_encode($payload, JSON_UNESCAPED_UNICODE),
        );

        return match (true) {
            $report->isSuccess() => 'sent',
            $report->isSubscriptionExpired() => 'expired',
            default => mb_substr($report->getReason(), 0, 300),
        };
    }
}
