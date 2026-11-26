<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\User;
use App\Support\Modules\Module;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

/** Módulo Identity: quem opera o sistema, como entra e sai (senha, link de acesso), a regra de senha. */
final class IdentityModule extends Module
{
    public function name(): string
    {
        return 'Identity';
    }

    public function boot(): void
    {
        // Tipo curto nas tabelas polimórficas (login_links), nunca o nome da classe (que muda se a classe mudar de lugar).
        Relation::morphMap(['user' => User::class]);

        // Toda permissão é uma ability do Gate: `$user->can('users.manage')`, `can:` nas rotas. O Administrador pode tudo;
        // os outros, o que o perfil concede. O catálogo de permissões e a tela de perfis chegam no bloco 6.
        Gate::before(fn (mixed $user, string $ability): ?bool => $user instanceof User && $user->active && $user->grants($ability) ? true : null);

        // Login: por e-mail + IP, para um ataque a um e-mail não travar os outros.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute((int) config('identity.login_attempts_per_minute'))
            ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));
        // Pedido de link: poucos por hora para o mesmo e-mail (não vira um canhão de e-mails).
        RateLimiter::for('access-link', fn (Request $request) => [
            Limit::perHour(5)->by('link:'.mb_strtolower((string) $request->input('email'))),
            Limit::perMinute(10)->by('link-ip:'.$request->ip()),
        ]);
    }
}
