<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Models\MenuItem;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Http\Panel\MenuDiscovery;
use App\Http\Panel\PermissionDiscovery;
use App\Support\Menu\MenuEntry;
use App\Support\Modules\Module;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use LogicException;
use Tests\TestCase;

/** Bloco 17: ícones nos menus, menus editáveis e permissões sem rota (ADR-031). */
final class MenuTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->super = User::factory()->create();
        $this->super->forceFill(['is_superadmin' => true])->save();
    }

    private function sync(): void
    {
        $this->artisan('permissions:sync')->assertSuccessful();
    }

    /** @return array<string, mixed> */
    private function group(array $menu, string $label): array
    {
        return collect($menu)->firstWhere('label', $label) ?? $this->fail("Grupo {$label} não está no menu.");
    }

    public function test_the_menu_comes_from_the_code_with_icons_and_only_what_the_person_can_see(): void
    {
        $sales = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => ['users.view']]);
        $bia = User::factory()->create(['role_id' => $sales->id]);

        $menu = $this->actingAs($bia)->getJson('/api/v1/me/menu')->assertOk()->json('data');
        $this->assertSame('Geral', $menu['main'][0]['label']);
        $this->assertSame(['label' => 'Início', 'to' => '/', 'icon' => 'home'], $menu['main'][0]['items'][0]);
        $admin = $this->group($menu['main'], 'Administração');
        $this->assertSame('settings', $admin['icon']);
        $this->assertSame([['label' => 'Usuários', 'to' => '/administracao/usuarios', 'icon' => 'user']], $admin['items']);
        $this->assertSame([], $menu['platform'], 'A plataforma é só do super administrador.');

        $super = $this->actingAs($this->super)->getJson('/api/v1/me/menu')->json('data');
        $this->assertSame(['Operação', 'Segurança', 'Termos e políticas', 'Menus e permissões'], array_column($super['platform'], 'label'));
        $this->assertContains(['label' => 'Aparência', 'to' => '/administracao/aparencia', 'icon' => 'palette'], $this->group($super['main'], 'Administração')['items']);
    }

    public function test_the_portal_has_its_own_menu(): void
    {
        $carla = PortalUser::factory()->create();
        $menu = $this->actingAs($carla, 'portal')->getJson('/api/v1/portal/me/menu')->assertOk()->json('data');

        $this->assertSame(['Portal'], array_column($menu['main'], 'label'));
        $this->assertSame(['/', '/ajuda', '/perfil'], array_column($menu['main'][0]['items'], 'to'));
    }

    public function test_a_change_on_the_screen_stays_over_the_code_and_the_code_still_updates_the_rest(): void
    {
        $users = MenuItem::query()->where('app', 'web')->where('key', '/administracao/usuarios')->sole();
        $this->actingAs($this->super)->postJson('/api/v1/resources/menus/actions/editar', [
            'ids' => [$users->id], 'label' => 'Equipe', 'group' => 'Administração', 'icon' => 'star', 'order' => 10, 'hidden' => false,
        ])->assertOk();
        $this->assertSame(['label' => 'Equipe', 'icon' => 'star', 'group_label' => null, 'sort' => null], $users->fresh()->only(['label', 'icon', 'group_label', 'sort']), 'Só o que mudou vira troca.');

        // O código muda o ícone do grupo e o nome do item: o grupo acompanha; a troca da tela continua valendo.
        config(['menu.groups.web.Administração.icon' => 'building']);
        $this->sync();
        $admin = $this->group($this->actingAs($this->super)->getJson('/api/v1/me/menu')->json('data.main'), 'Administração');
        $this->assertSame('building', $admin['icon']);
        $this->assertSame(['label' => 'Equipe', 'to' => '/administracao/usuarios', 'icon' => 'star'], $admin['items'][0]);

        // Voltar ao padrão do código.
        $this->actingAs($this->super)->postJson('/api/v1/resources/menus/actions/voltar-ao-padrao', ['ids' => [$users->id]])->assertOk();
        $admin = $this->group($this->actingAs($this->super)->getJson('/api/v1/me/menu')->json('data.main'), 'Administração');
        $this->assertSame(['label' => 'Usuários', 'to' => '/administracao/usuarios', 'icon' => 'user'], $admin['items'][0]);

        // Escondido some do menu (a tela continua existindo).
        $this->actingAs($this->super)->postJson('/api/v1/resources/menus/actions/editar', [
            'ids' => [$users->id], 'label' => 'Usuários', 'group' => 'Administração', 'icon' => 'user', 'order' => 10, 'hidden' => true,
        ])->assertOk();
        $admin = $this->group($this->actingAs($this->super)->getJson('/api/v1/me/menu')->json('data.main'), 'Administração');
        $this->assertNotContains('/administracao/usuarios', array_column($admin['items'], 'to'));
        $this->actingAs($this->super)->getJson('/api/v1/resources/usuarios')->assertOk();
    }

    public function test_what_leaves_the_code_becomes_orphan_and_comes_back_with_it(): void
    {
        config(['menu.items' => array_values(array_filter(config('menu.items'), fn (array $item) => $item['app'] !== 'portal' || $item['path'] !== '/perfil'))]);
        $this->sync();
        $profile = MenuItem::query()->where('app', 'portal')->where('key', '/perfil')->sole();
        $this->assertNotNull($profile->orphaned_at);
        $menu = $this->actingAs(PortalUser::factory()->create(), 'portal')->getJson('/api/v1/portal/me/menu')->json('data.main');
        $this->assertSame(['/', '/ajuda'], array_column($menu[0]['items'], 'to'));

        config(['menu.items' => [...config('menu.items'), ['path' => '/perfil', 'label' => 'Meu perfil', 'group' => 'Portal', 'icon' => 'user', 'order' => 90, 'app' => 'portal']]]);
        $this->sync();
        $this->assertNull($profile->fresh()->orphaned_at);
    }

    public function test_a_permission_without_route_is_declared_by_its_module(): void
    {
        app(ModuleRegistry::class)->register(new class extends Module
        {
            public function name(): string
            {
                return 'Products';
            }

            public function permissions(): array
            {
                return ['products.update_price' => ['Produtos', 'Atualizar o preço']];
            }

            public function menu(): array
            {
                return [MenuEntry::make('/produtos/precos', 'Preços', 'Produtos', 'tag', 'products.update_price')];
            }
        });
        $this->sync();

        $this->assertDatabaseHas('permissions', ['name' => 'products.update_price', 'group' => 'Produtos', 'label' => 'Atualizar o preço', 'orphaned_at' => null, 'source' => 'Módulo Products']);
        // A coluna Origem diz de onde cada permissão e cada item de menu vem no código.
        $this->assertSame('Tela Usuários', Permission::query()->where('name', 'users.manage')->value('source'));
        $this->assertSame('Rota portal-users.avatar · Tela Clientes do portal', Permission::query()->where('name', 'portal_users.view')->value('source'));
        $this->assertSame('Módulo Products (menu())', MenuItem::query()->where('key', '/produtos/precos')->value('source'));
        $this->assertSame('Tela Usuários (UsersScreen)', MenuItem::query()->where('key', '/administracao/usuarios')->value('source'));
        $role = Role::query()->create(['key' => 'precos', 'name' => 'Preços', 'permissions' => ['products.update_price']]);
        $ana = User::factory()->create(['role_id' => $role->id]);
        $this->assertTrue($ana->can('products.update_price'));
        $products = $this->group($this->actingAs($ana)->getJson('/api/v1/me/menu')->json('data.main'), 'Produtos');
        $this->assertSame([['label' => 'Preços', 'to' => '/produtos/precos', 'icon' => 'tag']], $products['items']);
    }

    public function test_the_same_permission_or_address_declared_twice_stops_the_sync(): void
    {
        Route::get('api/v1/teste-a', fn () => 'ok')->middleware(['api', 'auth:sanctum'])->permission('reports.view', 'Relatórios', 'Ver relatórios');
        config(['permissions' => ['reports.view' => ['group' => 'Relatórios', 'label' => 'Ver os relatórios']]]);
        $this->assertThrows(fn () => app(PermissionDiscovery::class)->all(), LogicException::class, 'reports.view');

        config(['permissions' => [], 'menu.items' => [...config('menu.items'), ['path' => '/administracao/usuarios', 'label' => 'Outra', 'group' => 'Geral', 'app' => 'web']]]);
        $this->assertThrows(fn () => app(MenuDiscovery::class)->all(), LogicException::class, '/administracao/usuarios');
    }

    public function test_every_route_name_and_every_screen_address_is_unique(): void
    {
        $names = array_filter(array_map(fn ($route) => $route->getName(), iterator_to_array(app('router')->getRoutes())));
        $this->assertSame([], array_keys(array_filter(array_count_values($names), fn (int $count) => $count > 1)), 'Nome de rota repetido.');

        $paths = array_map(fn (string $class) => $class::path(), config('screens.resources'));
        $this->assertSame([], array_keys(array_filter(array_count_values($paths), fn (int $count) => $count > 1)), 'Duas telas no mesmo endereço.');
    }

    public function test_permissions_screen_renames_for_roles_and_purges_orphans(): void
    {
        $permission = Permission::query()->where('name', 'users.view')->sole();
        $this->actingAs($this->super)->postJson('/api/v1/resources/permissoes/actions/editar', ['ids' => [$permission->id], 'label' => 'Ver a equipe', 'group' => 'Pessoas'])->assertOk();
        $this->assertSame(['Ver a equipe', 'Pessoas', 'users.view'], [$permission->fresh()->effectiveLabel(), $permission->fresh()->effectiveGroup(), $permission->name]);

        $form = $this->actingAs($this->super)->getJson('/api/v1/resources/perfis')->json('meta.actions');
        $groups = collect($form)->firstWhere('key', 'novo')['fields'];
        $catalog = collect($groups)->firstWhere('type', 'checkbox_groups')['groups'];
        $this->assertContains(['value' => 'users.view', 'label' => 'Ver a equipe'], collect($catalog)->firstWhere('label', 'Pessoas')['options']);

        // Órfã: só ela se apaga de vez, e sai dos perfis.
        $old = Permission::query()->create(['name' => 'old.thing', 'group' => 'Antigo', 'label' => 'Coisa velha', 'orphaned_at' => now()]);
        $role = Role::query()->create(['key' => 'velho', 'name' => 'Velho', 'permissions' => ['old.thing', 'users.view']]);
        $this->actingAs($this->super)->postJson('/api/v1/resources/permissoes/actions/excluir', ['ids' => [$permission->id]])->assertUnprocessable();
        $this->actingAs($this->super)->postJson('/api/v1/resources/permissoes/actions/excluir', ['ids' => [$old->id]])->assertOk();
        $this->assertModelMissing($old);
        $this->assertSame(['users.view'], $role->fresh()->permissions);
    }

    public function test_only_the_superadmin_edits_menus_and_permissions(): void
    {
        $admin = User::factory()->create(['role_id' => Role::administrator()->id]);
        $this->actingAs($admin)->getJson('/api/v1/resources/menus')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/v1/resources/permissoes')->assertForbidden();
        // Menus e permissões vêm do código: a tela edita, não cria.
        $actions = $this->actingAs($this->super)->getJson('/api/v1/resources/menus')->assertOk()->json('meta.actions');
        $this->assertNotContains('novo', array_column($actions, 'key'));
    }
}
