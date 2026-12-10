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

    public function test_the_screen_lists_every_module_and_only_the_superadmin_sees_it(): void
    {
        $admin = User::factory()->create(['role_id' => Role::administrator()->id]);
        $this->actingAs($admin)->getJson('/api/v1/system/modules')->assertForbidden();
        $this->actingAs($admin)->putJson('/api/v1/system/modules/Example', ['enabled' => false])->assertForbidden();

        $modules = collect($this->actingAs($this->super)->getJson('/api/v1/system/modules')->assertOk()->json('data'))->keyBy('name');
        $this->assertSame(array_keys(app(ModuleRegistry::class)->all()), $modules->keys()->all());
        $this->assertFalse($modules['System']['can_disable']);
        $this->assertFalse($modules['Identity']['can_disable']);
        $this->assertTrue($modules['Example']['enabled']);
        $this->assertSame(['Estados e cidades'], $modules['Example']['requires']);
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
        $role = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => ['example.contacts.view']]);
        $bia = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($bia)->getJson('/api/v1/resources/contatos')->assertOk();
        $this->assertContains('/cadastros/contatos', $this->menu($bia));

        $this->toggle('Example', false)->assertOk()->assertJsonPath('data.message', 'Exemplo (Contatos) desligado: sumiu do sistema. Os dados continuam guardados.');
        $bia = User::query()->find($bia->id);

        // Menu, tela, rotas, ajuda, permissões e o /auth/me.
        $this->assertNotContains('/cadastros/contatos', $this->menu($bia));
        $this->assertNotContains('/cadastros/painel-de-contatos', $this->menu($bia));
        $this->actingAs($bia)->getJson('/api/v1/resources/contatos')->assertNotFound();
        $this->actingAs($bia)->getJson('/api/v1/example/contacts/summary')->assertNotFound();
        $this->actingAs($bia)->getJson('/api/v1/help/screens/contatos')->assertNotFound();
        $this->actingAs($bia)->getJson('/api/v1/help/screens/painel-de-contatos')->assertNotFound();
        $this->assertNotContains('example.contacts.view', array_column(Permission::catalog(), 'name'));
        $this->assertNotContains('example', $this->actingAs($bia)->getJson('/api/v1/auth/me')->json('data.modules'));

        // Nada foi apagado: o perfil continua com a permissão, e ligar volta tudo.
        $this->assertSame(['example.contacts.view'], $role->fresh()->permissions);
        $this->toggle('Example', true)->assertOk();
        $this->actingAs($bia)->getJson('/api/v1/resources/contatos')->assertOk();
        $this->assertContains('/cadastros/contatos', $this->menu($bia));
        $this->assertContains('example.contacts.view', array_column(Permission::catalog(), 'name'));

        $this->assertSame(['Exemplo (Contatos)'], AuditEvent::query()->whereIn('action', ['system.module_disabled', 'system.module_enabled'])->pluck('metadata')->pluck('module')->unique()->values()->all());
        $this->assertSame(2, AuditEvent::query()->whereIn('action', ['system.module_disabled', 'system.module_enabled'])->count());
    }

    public function test_dependencies_turn_on_first_and_off_last(): void
    {
        $this->toggle('Territory', false)->assertUnprocessable()->assertJsonPath('message', 'Desligue antes: Exemplo (Contatos). Depende de Estados e cidades.');

        $this->toggle('Example', false)->assertOk();
        $this->toggle('Territory', false)->assertOk();
        $this->actingAs($this->super)->getJson('/api/v1/options/states?q=rio')->assertNotFound();

        $this->toggle('Example', true)->assertUnprocessable()->assertJsonPath('message', 'Ligue antes: Estados e cidades. Exemplo (Contatos) depende disso.');
        $this->toggle('Territory', true)->assertOk();
        $this->toggle('Example', true)->assertOk();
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
