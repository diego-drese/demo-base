<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Shared\Audit\AuditEvent;
use App\Providers\AppServiceProvider;
use App\Support\Cache\AppCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/** ADR-035: o cache da aplicação, sempre no Redis, por grupos que se limpam sozinhos; o super administrador limpa na mão. */
final class CacheTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->super = User::factory()->create();
        $this->super->forceFill(['is_superadmin' => true])->save();
    }

    /** @return list<string> as consultas feitas por $run */
    private function queries(callable $run): array
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $run();
        DB::getEventDispatcher()->forget('Illuminate\Database\Events\QueryExecuted');

        return $queries;
    }

    public function test_the_cache_is_always_redis_never_file_or_database(): void
    {
        $config = require config_path('cache.php');
        $this->assertSame(['array', 'redis'], array_keys($config['stores']), 'Só o Redis (e o array dos testes).');
        $this->assertFalse(DB::getSchemaBuilder()->hasTable('cache'), 'Sem tabela de cache no banco.');

        config(['cache.default' => 'file']);
        $this->assertThrows(fn () => (new AppServiceProvider($this->app))->boot(), RuntimeException::class, 'Redis');
        config(['cache.default' => 'database']);
        $this->assertThrows(fn () => (new AppServiceProvider($this->app))->boot(), RuntimeException::class, 'Redis');
    }

    public function test_the_role_permissions_come_from_the_cache_and_saving_the_role_clears_it(): void
    {
        $role = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => ['users.view']]);
        $bia = User::factory()->create(['role_id' => $role->id]);
        $this->assertTrue($bia->can('users.view'));

        $queries = $this->queries(fn () => $this->assertFalse(User::query()->find($bia->id)->can('users.manage')));
        $this->assertSame([], array_filter($queries, fn (string $sql) => str_contains($sql, '`roles`')), 'O perfil não vai ao banco de novo.');

        // Mudou o perfil: vale na hora (o cache é limpo ao salvar).
        $role->update(['permissions' => ['users.view', 'users.manage']]);
        $this->assertTrue(User::query()->find($bia->id)->can('users.manage'));
        $this->actingAs(User::query()->find($bia->id))->getJson('/api/v1/auth/me')->assertJsonPath('data.permissions', ['users.view', 'users.manage']);
    }

    public function test_the_menu_is_cached_per_role_and_changes_with_the_role(): void
    {
        $role = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => []]);
        $bia = User::factory()->create(['role_id' => $role->id]);
        $paths = fn () => collect($this->actingAs(User::query()->find($bia->id))->getJson('/api/v1/me/menu')->json('data.main'))->pluck('items.*.to')->flatten()->all();

        $this->assertNotContains('/administracao/usuarios', $paths());
        $queries = $this->queries(fn () => $paths());
        $this->assertSame([], array_filter($queries, fn (string $sql) => str_contains($sql, '`menu_items`')), 'O menu vem do cache.');

        $role->update(['permissions' => ['users.view']]);
        $this->assertContains('/administracao/usuarios', $paths());
    }

    public function test_the_bell_count_is_cached_and_follows_new_and_read_notifications(): void
    {
        $ana = User::factory()->create();
        $count = fn () => $this->actingAs($ana)->getJson('/api/v1/me/notifications/unread')->json('data.unread');
        $this->assertSame(0, $count());

        app(Notifier::class)->notify('general.test', [$ana], 'Teste');
        $this->assertSame(1, $count());
        $queries = $this->queries(fn () => $count());
        $this->assertSame([], array_filter($queries, fn (string $sql) => str_contains($sql, '`notifications`')));

        $this->actingAs($ana)->postJson('/api/v1/me/notifications/read-all')->assertOk();
        $this->assertSame(0, $count());
    }

    public function test_static_lists_and_help_come_from_the_cache(): void
    {
        $this->actingAs($this->super)->getJson('/api/v1/options/states?q=rio')->assertOk();
        $queries = $this->queries(fn () => $this->actingAs($this->super)->getJson('/api/v1/options/states?q=rio')->assertOk()->assertJsonPath('total', 3));
        $this->assertSame([], array_filter($queries, fn (string $sql) => str_contains($sql, '`states`')), 'Estados vêm do cache.');

        $first = $this->actingAs($this->super)->getJson('/api/v1/help/screens/usuarios')->json('data.html');
        $this->assertSame($first, $this->actingAs($this->super)->getJson('/api/v1/help/screens/usuarios')->json('data.html'));
    }

    public function test_a_change_inside_a_transaction_clears_only_after_the_commit(): void
    {
        $calls = 0;
        $read = function () use (&$calls): int {
            return AppCache::remember('perfis', 'teste', function () use (&$calls): int {
                return ++$calls;
            });
        };
        $this->assertSame(1, $read());
        DB::transaction(function () use ($read): void {
            AppCache::forget('perfis');
            $this->assertSame(1, $read(), 'Antes do commit, o cache continua.');
        });
        $this->assertSame(2, $read(), 'Depois do commit, o grupo foi limpo.');
    }

    public function test_only_the_superadmin_sees_and_clears_the_cache_and_it_is_audited(): void
    {
        $admin = User::factory()->create(['role_id' => Role::administrator()->id]);
        $this->actingAs($admin)->getJson('/api/v1/system/cache')->assertForbidden();
        $this->actingAs($admin)->postJson('/api/v1/system/cache/clear', ['group' => 'menu'])->assertForbidden();

        $groups = $this->actingAs($this->super)->getJson('/api/v1/system/cache')->assertOk()->json('data.groups');
        $this->assertSame(array_keys(config('app_cache.groups')), array_column($groups, 'key'));

        $calls = 0;
        $read = function () use (&$calls): int {
            return AppCache::remember('menu', 'teste', function () use (&$calls): int {
                return ++$calls;
            });
        };
        $read();
        $this->actingAs($this->super)->postJson('/api/v1/system/cache/clear', ['group' => 'menu'])->assertOk()->assertJsonPath('data.message', 'Cache limpo: Menus.');
        $this->assertSame(2, $read());
        $this->assertNotNull(collect($this->actingAs($this->super)->getJson('/api/v1/system/cache')->json('data.groups'))->firstWhere('key', 'menu')['cleared_at']);
        $this->assertSame(['group' => 'Menus'], AuditEvent::query()->where('action', 'system.cache_cleared')->sole()->metadata);

        $this->actingAs($this->super)->postJson('/api/v1/system/cache/clear')->assertOk()->assertJsonPath('data.message', 'Cache limpo: todos os grupos.');
        $this->assertSame(3, $read());
        $this->actingAs($this->super)->postJson('/api/v1/system/cache/clear', ['group' => 'nada'])->assertUnprocessable();

        $this->artisan('app-cache:clear', ['group' => 'menu'])->assertSuccessful();
        $this->assertSame(4, $read());
        $this->artisan('app-cache:clear', ['group' => 'nada'])->assertFailed();
    }
}
