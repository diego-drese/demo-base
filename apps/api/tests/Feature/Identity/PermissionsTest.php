<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Bloco 6: o catálogo de permissões vem sozinho das rotas e das telas (ADR-010). */
final class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Rotas que exigem login mas não uma permissão: o que toda pessoa logada pode (a própria sessão, a foto, as telas
     * genéricas, que conferem a permissão do Resource por dentro).
     */
    private const array ONLY_LOGGED_IN = [
        'auth.me', 'auth.logout', 'avatars.show',
        'auth.mfa.setup', 'auth.mfa.confirm', 'auth.mfa.verify', 'auth.mfa.disable',
        'me.profile', 'me.password', 'me.preferences',
        'me.notifications.index', 'me.notifications.unread', 'me.notifications.read-all', 'me.notifications.read',
        'me.notifications.preferences', 'me.notifications.preferences.save', 'me.notifications.push.subscribe',
        'me.notifications.push.unsubscribe', 'me.notifications.test', 'me.sessions', 'me.sessions.others', 'me.sessions.revoke',
        'me.terms.index', 'me.terms.accept', 'me.menu', 'help.screen', 'help.manual',
        'resources.index', 'resources.show', 'resources.run', 'resources.export', 'options',
    ];

    public function test_the_catalog_is_synced_after_migrations_from_the_screens(): void
    {
        $catalog = Permission::query()->current()->orderBy('name')->get(['name', 'group', 'label'])->toArray();

        $this->assertContains(['name' => 'users.view', 'group' => 'Administração', 'label' => 'Ver usuários'], $catalog);
        $this->assertContains(['name' => 'users.manage', 'group' => 'Administração', 'label' => 'Cadastrar e alterar usuários'], $catalog);
        $this->assertContains(['name' => 'roles.view', 'group' => 'Administração', 'label' => 'Ver perfis'], $catalog);
        $this->assertContains(['name' => 'roles.manage', 'group' => 'Administração', 'label' => 'Cadastrar e alterar perfis'], $catalog);
    }

    public function test_a_route_with_permission_enters_the_catalog_and_a_missing_one_becomes_orphan(): void
    {
        Route::get('api/v1/teste-relatorio', fn () => 'ok')->middleware(['api', 'auth:sanctum'])->permission('reports.view', 'Relatórios', 'Ver relatórios');
        $this->artisan('permissions:sync')->assertSuccessful();
        $this->assertDatabaseHas('permissions', ['name' => 'reports.view', 'group' => 'Relatórios', 'orphaned_at' => null]);

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/v1/teste-relatorio')->assertForbidden();

        Permission::query()->create(['name' => 'antiga.coisa', 'group' => 'Antigo', 'label' => 'Algo que sumiu']);
        $this->artisan('permissions:sync')->assertSuccessful();
        $this->assertNotNull(Permission::query()->where('name', 'antiga.coisa')->value('orphaned_at'));
    }

    public function test_every_route_that_needs_login_declares_a_permission_or_is_explicitly_only_logged_in(): void
    {
        $offenders = [];
        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();
            $needsLogin = in_array('auth:sanctum', $middleware, true) || in_array('auth', $middleware, true);
            if (! $needsLogin || str_starts_with($route->uri(), 'horizon') || str_starts_with($route->uri(), 'pulse')) {
                continue;
            }
            // Do super administrador (ADR-019): a habilidade system.panel, fora do catálogo de perfis.
            $superadmin = in_array('can:system.panel', $middleware, true);
            if ($route->getAction('permission') === null && ! $superadmin && ! in_array($route->getName(), self::ONLY_LOGGED_IN, true)) {
                $offenders[] = $route->methods()[0].' '.$route->uri();
            }
        }

        $this->assertSame([], $offenders, "Rota sem permissão: declare ->permission(...) ou ponha em ONLY_LOGGED_IN.\n".implode("\n", $offenders));
    }
}
