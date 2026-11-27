<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Ports;

/**
 * Quem pode receber uma notificação (ADR-029). A equipe e o cliente do portal implementam (Identity); um tipo novo de
 * pessoa também. O módulo de notificações não conhece as tabelas de quem recebe: guarda o tipo e o id.
 */
interface Recipient
{
    /** "user", "portal_user"... */
    public function accountType(): string;

    public function getAuthIdentifier();

    public function notificationEmail(): ?string;

    /** Pessoa desativada não recebe nada. */
    public function canReceiveNotifications(): bool;

    /**
     * Os públicos da pessoa ("user", "portal_user", e também "superadmin"): o catálogo diz quem recebe cada tipo.
     *
     * @return list<string>
     */
    public function notificationAudiences(): array;
}
