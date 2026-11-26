<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\LoginLinks;
use App\Domain\Identity\Mail\NewDeviceMail;
use App\Domain\Identity\Models\LoginLink;
use App\Domain\Identity\Models\User;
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
    public function __construct(private readonly DeviceSessions $sessions, private readonly LoginLinks $links) {}

    public function __invoke(User $user, Request $request): void
    {
        Auth::guard('web')->login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->forceFill(['last_login_at' => now()])->save();
        [$session, $newDevice] = $this->sessions->start($user, $request);

        if ($newDevice) {
            [$token] = $this->links->issue($user, LoginLink::REVOKE_SESSION, 60 * 24 * 7, $session->id);
            Mail::to($user->email)->queue(new NewDeviceMail(
                $user->name,
                $session->device_label,
                $session->ip,
                now()->setTimezone((string) config('app.timezone'))->format('d/m/Y H:i'),
                rtrim((string) config('app.frontend_url'), '/').'/nao-fui-eu/'.$token,
                (string) config('app.name'),
            ));
        }
    }
}
