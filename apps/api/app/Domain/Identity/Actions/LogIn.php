<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Account;
use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\LoginLinks;
use App\Domain\Identity\Mail\NewDeviceMail;
use App\Domain\Identity\Mfa;
use App\Domain\Identity\Models\LoginLink;
use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\System\Ports\Branding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

/**
 * Abre a sessão de quem já foi conferido (por senha ou por link): sessão do Laravel renovada (evita sequestro de
 * sessão), a sessão do aparelho e a data do último acesso. Aparelho novo para quem já tinha entrado de outro: aviso por
 * e-mail com "Não fui eu" (link de uso único, 7 dias), como no seadv2.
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
            [$token] = $this->links->issue($user, LoginLink::REVOKE_SESSION, 60 * 24 * 7, $session->id);
            Mail::to($user->email)->queue(new NewDeviceMail(
                $user->name,
                $session->device_label,
                $session->ip,
                now()->setTimezone((string) config('app.timezone'))->format('d/m/Y H:i'),
                $user->appUrl().'/nao-fui-eu/'.$token,
                app(Branding::class)->name(),
            ));
        }
    }
}
