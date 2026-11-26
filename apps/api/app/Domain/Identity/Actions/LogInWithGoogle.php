<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\PortalUser;
use App\Domain\Shared\Audit\AuditLogger;
use DomainException;
use Illuminate\Http\Request;

/**
 * Entrar no portal com a conta do Google (ADR-009/025; desligado por padrão, PORTAL_GOOGLE_ENABLED). Só para quem já é
 * cliente: acha pela conta do Google já ligada ou pelo e-mail (verificado pelo Google) e liga as duas na primeira vez.
 * Não cria cadastro: o cliente nasce pela tela da equipe. Nunca vale para a equipe (ADR-007).
 */
final class LogInWithGoogle
{
    public function __construct(private readonly LogIn $logIn, private readonly AuditLogger $audit) {}

    public function __invoke(string $googleId, ?string $email, bool $emailVerified, Request $request): PortalUser
    {
        $user = PortalUser::query()->where('google_id', $googleId)->first();
        if ($user === null && $email !== null && $emailVerified) {
            $user = PortalUser::query()->where('email', mb_strtolower(trim($email)))->whereNull('google_id')->first();
            if ($user !== null) {
                $user->forceFill(['google_id' => $googleId])->save();
                $this->audit->record('auth.google_linked', $user, actor: $user);
            }
        }

        if ($user === null || ! $user->active) {
            $this->audit->record('auth.login_failed', $user, metadata: ['email' => $email, 'method' => 'google'], actor: false);

            throw new DomainException('Não encontramos um cadastro ativo com esta conta do Google. Fale com a empresa.');
        }

        ($this->logIn)($user, $request, 'google');

        return $user;
    }
}
