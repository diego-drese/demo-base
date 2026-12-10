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

    public function label(): string
    {
        return 'Notificações';
    }

    public function description(): string
    {
        return 'O sino, os avisos por e-mail e push e as preferências de cada pessoa. Desligado, ninguém é avisado.';
    }

    /** Módulo da casca: ligado até alguém desligar em Plataforma → Módulos (ADR-037). */
    public function enabledByDefault(): bool
    {
        return true;
    }

    /** Desligado, quem manda aviso (login, termos, plataforma) continua funcionando, sem avisar ninguém. */
    public function whenDisabled(): array
    {
        return [Notifier::class => SilentNotifier::class];
    }

    public function bindings(): array
    {
        return [Notifier::class => Notify::class, PushSender::class => WebPushSender::class];
    }
}
