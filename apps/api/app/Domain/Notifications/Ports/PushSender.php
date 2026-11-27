<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Ports;

use App\Domain\Notifications\Models\PushSubscription;

/**
 * Entrega de push num aparelho (ADR-029). Hoje: Web Push (Infrastructure/WebPush). Um app nativo ou um executável no
 * futuro liga outro adaptador (Firebase, por exemplo) no NotificationsModule::bindings(), sem mexer no resto.
 */
interface PushSender
{
    public function enabled(): bool;

    public function publicKey(): ?string;

    /**
     * @param  array{title: string, body: ?string, url: ?string, tag: string}  $payload
     * @return 'sent'|'expired'|string 'expired' = o aparelho desistiu (apagar a inscrição); outro texto = o erro
     */
    public function send(PushSubscription $subscription, array $payload): string;
}
