<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Notifications\Models\Notification;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Shared\Audit\AuditEvent;
use App\Domain\System\Listeners\AlertFailedJob;
use App\Domain\Terms\NoPendingTerms;
use App\Domain\Terms\Ports\PendingTerms;
use App\Support\Menu\MenuEntry;
use App\Support\Modules\Module;
use App\Support\Modules\ModuleRegistry;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** ADR-037: o super administrador liga e desliga módulos em Plataforma → Módulos; desligado some, os dados ficam. */
final class ModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->super = User::factory()->create();
        $this->super->forceFill(['is_superadmin' => true])->save();
    }

    private function toggle(string $module, bool $enabled): TestResponse
    {
        return $this->actingAs($this->super)->putJson("/api/v1/system/modules/{$module}", ['enabled' => $enabled]);
    }

    /** @return list<string> os endereços do menu principal de quem está logado */
    private function menu(User $user): array
    {
        return collect($this->actingAs($user)->getJson('/api/v1/me/menu')->json('data.main'))->pluck('items.*.to')->flatten()->all();
    }

    /**
     * Um módulo de mentira, com menu e permissão, que depende de Estados e cidades. O teste não usa o exemplo Contatos:
     * a CI roda também sem ele (make remove-example).
     */
    private function sales(): Module
    {
        $module = new class extends Module
        {
            public function name(): string
            {
                return 'ZzSales';
            }

            public function label(): string
            {
                return 'Vendas';
            }

            public function enabledByDefault(): bool
            {
                return true;
            }

            public function requires(): array
            {
                return ['Territory'];
            }

            public function permissions(): array
            {
                return ['zz_sales.view' => ['Vendas', 'Ver as vendas']];
            }

            public function menu(): array
            {
                return [MenuEntry::make('/vendas', 'Vendas', 'Cadastros', 'cart', 'zz_sales.view')];
            }
        };
        app(ModuleRegistry::class)->register($module);
        $this->artisan('permissions:sync')->assertSuccessful();

        return $module;
    }

    public function test_the_screen_lists_every_module_and_only_the_superadmin_sees_it(): void
    {
        $this->sales();
        $admin = User::factory()->create(['role_id' => Role::administrator()->id]);
        $this->actingAs($admin)->getJson('/api/v1/system/modules')->assertForbidden();
        $this->actingAs($admin)->putJson('/api/v1/system/modules/Audit', ['enabled' => false])->assertForbidden();

        $modules = collect($this->actingAs($this->super)->getJson('/api/v1/system/modules')->assertOk()->json('data'))->keyBy('name');
        $this->assertSame(array_keys(app(ModuleRegistry::class)->all()), $modules->keys()->all());
        $this->assertFalse($modules['System']['can_disable']);
        $this->assertFalse($modules['Identity']['can_disable']);
        $this->assertTrue($modules['Audit']['enabled']);
        $this->assertSame(['Estados e cidades'], $modules['ZzSales']['requires']);
    }

    public function test_system_and_identity_never_turn_off(): void
    {
        $this->toggle('Identity', false)->assertUnprocessable()->assertJsonPath('message', 'Acesso não pode ser desligado: sem ele o sistema não abre.');
        $this->toggle('System', false)->assertUnprocessable();
        $this->toggle('Nada', false)->assertUnprocessable();
        $this->assertContains('identity', app(ModuleSwitch::class)->enabledSlugs());
    }

    public function test_a_disabled_module_disappears_but_its_data_stays_and_comes_back(): void
    {
        $this->sales();
        $role = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => ['zz_sales.view']]);
        $bia = User::factory()->create(['role_id' => $role->id]);
        $this->assertContains('/vendas', $this->menu($bia));
        $this->assertContains('zz_sales.view', array_column(Permission::catalog(), 'name'));

        $this->toggle('ZzSales', false)->assertOk()->assertJsonPath('data.message', 'Vendas desligado: sumiu do sistema. Os dados continuam guardados.');
        $bia = User::query()->find($bia->id);
        $this->assertNotContains('/vendas', $this->menu($bia));
        $this->assertNotContains('zz_sales.view', array_column(Permission::catalog(), 'name'));
        $this->assertNotContains('zz_sales', $this->actingAs($bia)->getJson('/api/v1/auth/me')->json('data.modules'));
        // Nada foi apagado: o perfil continua com a permissão.
        $this->assertSame(['zz_sales.view'], $role->fresh()->permissions);

        // Uma tela Resource da pasta do módulo (Auditoria): tela, ajuda e menu da plataforma somem.
        $platform = fn (): array => collect($this->actingAs($this->super)->getJson('/api/v1/me/menu')->json('data.platform'))->pluck('items.*.to')->flatten()->all();
        $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria')->assertOk();
        $this->toggle('Audit', false)->assertOk();
        $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria')->assertNotFound();
        $this->actingAs($this->super)->getJson('/api/v1/help/screens/auditoria')->assertNotFound();
        $this->assertNotContains('/plataforma/auditoria', $platform());

        // Ligar volta tudo.
        $this->toggle('ZzSales', true)->assertOk();
        $this->toggle('Audit', true)->assertOk();
        $this->assertContains('/vendas', $this->menu(User::query()->find($bia->id)));
        $this->assertContains('zz_sales.view', array_column(Permission::catalog(), 'name'));
        $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria')->assertOk();
        $this->assertContains('/plataforma/auditoria', $platform());

        $this->assertSame(4, AuditEvent::query()->whereIn('action', ['system.module_disabled', 'system.module_enabled'])->count());
    }

    public function test_dependencies_turn_on_first_and_off_last(): void
    {
        $this->sales();
        $refusal = (string) $this->toggle('Territory', false)->assertUnprocessable()->json('message');
        $this->assertStringStartsWith('Desligue antes: ', $refusal);
        $this->assertStringContainsString('Vendas', $refusal);
        $this->assertStringEndsWith('. Depende de Estados e cidades.', $refusal);

        // Todos os que dependem de Estados e cidades (Vendas e, com o exemplo instalado, Contatos) desligam antes.
        $dependents = array_filter(app(ModuleRegistry::class)->all(), static fn (Module $module): bool => in_array('Territory', $module->requires(), true));
        foreach ($dependents as $dependent) {
            $this->toggle($dependent->name(), false)->assertOk();
        }
        $this->toggle('Territory', false)->assertOk();
        $this->actingAs($this->super)->getJson('/api/v1/options/states?q=rio')->assertNotFound();

        $this->toggle('ZzSales', true)->assertUnprocessable()->assertJsonPath('message', 'Ligue antes: Estados e cidades. Vendas depende disso.');
        $this->toggle('Territory', true)->assertOk();
        $this->toggle('ZzSales', true)->assertOk();
        $this->actingAs($this->super)->getJson('/api/v1/options/states?q=rio')->assertOk();
    }

    public function test_with_notifications_off_nobody_is_notified_and_the_bell_is_gone(): void
    {
        $ana = User::factory()->create();
        $this->toggle('Notifications', false)->assertOk();

        $this->assertSame(0, app(Notifier::class)->notify('general.test', [$ana], 'Teste'));
        $this->assertSame(0, Notification::query()->count());
        $this->actingAs($ana)->getJson('/api/v1/me/notifications/unread')->assertNotFound();
        $this->actingAs($ana)->getJson('/api/v1/help/manual/notificacoes')->assertNotFound();
        $this->assertNotContains('notificacoes', array_column($this->actingAs($ana)->getJson('/api/v1/help/manual')->json('data.pages'), 'key'));

        $this->toggle('Notifications', true)->assertOk();
        $this->assertSame(1, app(Notifier::class)->notify('general.test', [$ana], 'Teste'));
    }

    public function test_with_terms_off_nobody_has_to_accept_anything(): void
    {
        $this->assertNotInstanceOf(NoPendingTerms::class, app(PendingTerms::class));
        $this->toggle('Terms', false)->assertOk();
        $this->assertInstanceOf(NoPendingTerms::class, app(PendingTerms::class));
        $this->actingAs($this->super)->getJson('/api/v1/resources/termos')->assertNotFound();
    }

    public function test_a_new_module_starts_off_for_the_client_and_on_in_dev(): void
    {
        $module = new class extends Module
        {
            public function name(): string
            {
                return 'ZzSales';
            }
        };
        app(ModuleRegistry::class)->register($module);
        $switch = app(ModuleSwitch::class);

        $this->assertTrue($switch->enabled('ZzSales'), 'Nos testes (e no dev), nasce ligado.');
        $this->app['env'] = 'production';
        $this->assertFalse($switch->enabled('ZzSales'), 'No servidor do cliente, nasce desligado.');
        $this->assertTrue($switch->enabled('Notifications'), 'Os da casca nascem ligados.');

        $this->toggle('ZzSales', true)->assertOk();
        $this->assertTrue($switch->enabled('ZzSales'));
    }

    public function test_each_listener_runs_once(): void
    {
        // Antes do ADR-037 o registro e o provider ligavam o mesmo ouvinte duas vezes.
        $this->assertCount(1, array_filter(Event::getRawListeners()[JobFailed::class] ?? [], static fn ($listener) => $listener === AlertFailedJob::class));
    }
}
