<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Abre a sessão de quem já foi conferido (por senha ou por link): sessão do Laravel renovada (evita sequestro de sessão)
 * e a data do último acesso. As sessões por dispositivo e o aviso de dispositivo novo chegam no bloco 7.
 */
final class LogIn
{
    public function __invoke(User $user, Request $request): void
    {
        Auth::guard('web')->login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->forceFill(['last_login_at' => now()])->save();
    }
}
