<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Ports\People;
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

    public function label(): string
    {
        return 'Acesso';
    }

    public function description(): string
    {
        return 'Entrar, usuários, perfis e permissões, sessões e MFA.';
    }

    /** Sem ele o sistema não abre (ADR-037). */
    public function canBeDisabled(): bool
    {
        return false;
    }

    public function bindings(): array
    {
        return [People::class => EloquentPeople::class];
    }

    public function boot(): void
    {
        // Tipo curto nas tabelas polimórficas (login_links), nunca o nome da classe (que muda se a classe mudar de lugar).
        Relation::morphMap(['user' => User::class, 'portal_user' => PortalUser::class]);

        // Toda permissão é uma ability do Gate: `$user->can('users.manage')`, `can:` nas rotas. Super administrador e
        // Administrador podem tudo; os outros, o que o perfil concede (catálogo: `permissions:sync`, ADR-010/019).
        // Só vale para nomes de permissão ("recurso.acao"). As habilidades internas (viewHorizon, viewPulse) e as "system.*"
        // (painel do sistema) NÃO passam por aqui: nem o perfil Administrador as tem, só o super administrador.
        Gate::before(fn (mixed $user, string $ability): ?bool => $user instanceof User && $user->active && self::isPermission($ability) && $user->grants($ability) ? true : null);

        // Painel do sistema (Horizon, Pulse, auditoria, saúde): só super administrador (ADR-019).
        Gate::define('system.panel', fn (User $user): bool => $user->active && $user->is_superadmin);

        // Login: por e-mail + IP, para um ataque a um e-mail não travar os outros.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute((int) config('identity.login_attempts_per_minute'))
            ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));
        // Pedido de link: poucos por hora para o mesmo e-mail (não vira um canhão de e-mails).
        RateLimiter::for('access-link', fn (Request $request) => [
            Limit::perHour(5)->by('link:'.mb_strtolower((string) $request->input('email'))),
            Limit::perMinute(10)->by('link-ip:'.$request->ip()),
        ]);
    }

    /** "recurso.acao" do catálogo: tem ponto e não é do painel do sistema. */
    public static function isPermission(string $ability): bool
    {
        return str_contains($ability, '.') && ! str_starts_with($ability, 'system.');
    }
}
