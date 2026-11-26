<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Exceptions\InvalidAccessLink;
use App\Domain\Identity\LoginLinks;
use App\Domain\Identity\Models\LoginLink;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditLogger;
use Illuminate\Http\Request;

/**
 * Usa o link de acesso: gasta o link, grava a senha nova (obrigatória no primeiro acesso, opcional nos outros) e entra.
 * A senha já chega validada pela PasswordPolicy.
 */
final class CompleteAccess
{
    public function __construct(private readonly LoginLinks $links, private readonly LogIn $logIn, private readonly AuditLogger $audit) {}

    public function __invoke(string $token, ?string $password, Request $request): User
    {
        $link = $this->links->consume($token, LoginLink::ACCESS);
        $user = $link?->account;

        if (! $user instanceof User || ! $user->active) {
            throw new InvalidAccessLink;
        }
        if (! $user->hasPassword() && ($password === null || $password === '')) {
            throw new \DomainException('Escolha uma senha para o seu primeiro acesso.');
        }

        if ($password !== null && $password !== '') {
            $user->forceFill(['password' => $password])->save();
            $this->audit->record('auth.password_changed', $user, metadata: ['method' => 'link'], actor: $user);
        }

        ($this->logIn)($user, $request, 'link');

        return $user;
    }

    /** O que a tela mostra antes de usar o link: de quem é e se é o primeiro acesso. Null = link inválido. */
    public function preview(string $token): ?User
    {
        $user = $this->links->peek($token, LoginLink::ACCESS)?->account;

        return $user instanceof User && $user->active ? $user : null;
    }
}
