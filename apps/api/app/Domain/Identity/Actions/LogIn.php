<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Account;
use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\LoginLinks;
use App\Domain\Identity\Mfa;
use App\Domain\Identity\Models\LoginLink;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Shared\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Abre a sessão de quem já foi conferido (por senha ou por link): sessão do Laravel renovada (evita sequestro de
 * sessão), a sessão do aparelho e a data do último acesso. Aparelho novo para quem já tinha entrado de outro: a
 * notificação "security.new_device" com "Não fui eu" (link de uso único, 7 dias), como no seadv2.
 */
final class LogIn
{
    public function __construct(private readonly DeviceSessions $sessions, private readonly LoginLinks $links, private readonly AuditLogger $audit) {}

    /** @param 'password'|'link'|'google' $method como a pessoa provou quem é (vai para a auditoria) */
    public function __invoke(Account $user, Request $request, string $method = 'password'): void
    {
        Auth::guard($user->guardName())->login($user);

        if ($request->hasSession()) {
            // Login novo pede o código de novo: nada de "já passou pelo MFA" herdado de outra sessão neste navegador.
            $request->session()->forget([Mfa::SESSION_PASSED, DeviceSessions::SESSION_KEY]);
            $request->session()->regenerate();
        }

        $user->forceFill(['last_login_at' => now()])->save();
        [$session, $newDevice] = $this->sessions->start($user, $request);
        $this->audit->record('auth.login', $user, metadata: ['method' => $method, 'device' => $session->device_label, 'new_device' => $newDevice], actor: $user);

        if ($newDevice) {
            // Aparelho novo para quem já tinha entrado de outro: aviso no sino, por e-mail e no push, com "Não fui eu"
            // (link de uso único, 7 dias). ADR-021/029.
            [$token] = $this->links->issue($user, LoginLink::REVOKE_SESSION, 60 * 24 * 7, $session->id);
            $when = now()->setTimezone((string) config('app.timezone'))->format('d/m/Y H:i');
            app(Notifier::class)->notify(
                'security.new_device',
                [$user],
                'Um aparelho novo entrou na sua conta',
                "{$session->device_label}, em {$when}".($session->ip ? " (IP {$session->ip})" : '').'. Se não foi você, encerre esse acesso agora e troque a senha.',
                $user->appUrl().'/nao-fui-eu/'.$token,
                ['action_label' => 'Não fui eu'],
            );
        }
    }
}
