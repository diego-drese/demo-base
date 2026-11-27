<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Domain\Notifications\Actions\Notify;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Notifications\Ports\PushSender;
use App\Infrastructure\WebPush\WebPushSender;
use App\Support\Modules\Module;

/**
 * Módulo Notifications (ADR-029; base: seadv2): o sino, as entregas por e-mail e push e as preferências de cada pessoa.
 * Outros módulos mandam pela porta `Notifier`; quem recebe implementa `Recipient`. O push sai por `PushSender`
 * (hoje Web Push; um app nativo liga outro adaptador aqui).
 */
final class NotificationsModule extends Module
{
    public function name(): string
    {
        return 'Notifications';
    }

    public function bindings(): array
    {
        return [Notifier::class => Notify::class, PushSender::class => WebPushSender::class];
    }
}
