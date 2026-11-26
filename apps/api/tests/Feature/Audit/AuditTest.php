<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

/** Bloco 8: a auditoria (ADR-022). Quem fez o quê, de onde, antes → depois; só o super administrador vê. */
final class AuditTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->super = User::factory()->create(['name' => 'Equipe Técnica']);
        $this->super->forceFill(['is_superadmin' => true])->save();
    }

    public function test_creating_and_changing_a_user_records_who_what_and_before_after_without_secrets(): void
    {
        $admin = User::factory()->administrator()->create(['name' => 'Ana Admin']);
        $vendas = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => []]);
        $suporte = Role::query()->create(['key' => 'suporte', 'name' => 'Suporte', 'permissions' => []]);

        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'Bia', 'email' => 'bia@empresa.com', 'role_id' => $vendas->id])->assertOk();
        $bia = User::query()->where('email', 'bia@empresa.com')->firstOrFail();
        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/editar', ['ids' => [$bia->id], 'name' => 'Bia Souza', 'email' => 'bia@empresa.com', 'role_id' => $suporte->id, 'home_path' => '/', 'active' => true])->assertOk();
        $bia->forceFill(['password' => Str::password(16), 'two_factor_secret' => Str::random(32)])->save();

        $created = AuditEvent::query()->where('action', 'user.created')->where('resource_id', (string) $bia->id)->firstOrFail();
        $this->assertSame('Ana Admin', $created->actor_name);
        $this->assertSame('web', $created->origin);
        $this->assertSame('Vendas', $created->changes['after']['role_id']);

        $updated = AuditEvent::query()->where('action', 'user.updated')->where('resource_id', (string) $bia->id)->firstOrFail();
        $this->assertSame(['name' => 'Bia', 'role_id' => 'Vendas'], $updated->changes['before']);
        $this->assertSame(['name' => 'Bia Souza', 'role_id' => 'Suporte'], $updated->changes['after']);

        // Senha e segredo do MFA mudaram, mas nada disso entra (e não sobra evento vazio).
        $this->assertSame(1, AuditEvent::query()->where('action', 'user.updated')->where('resource_id', (string) $bia->id)->count());
        $this->assertStringNotContainsString('two_factor', (string) json_encode(AuditEvent::query()->pluck('changes')));
        $this->assertStringNotContainsString('password', (string) json_encode(AuditEvent::query()->pluck('changes')));
    }

    public function test_changing_role_permissions_shows_what_left_and_what_entered(): void
    {
        $role = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => ['users.view', 'roles.view']]);
        $role->update(['permissions' => ['users.view', 'users.manage']]);
        $event = AuditEvent::query()->where('action', 'role.updated')->firstOrFail();

        $detail = $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria/'.$event->id)->assertOk();

        $this->assertSame('Perfil: alteração', $detail->json('data.title'));
        $changes = collect($detail->json('data.sections'))->firstWhere('title', 'O que mudou');
        $this->assertSame([['field' => 'Permissões', 'before' => 'roles.view', 'after' => 'users.manage']], $changes['table']['rows']);
    }

    public function test_access_events_login_failure_and_logout_are_recorded(): void
    {
        $pw = Str::password(16);
        $ana = User::factory()->create(['email' => 'ana@empresa.com', 'password' => $pw]);

        $this->postJson('/api/v1/auth/login', ['email' => 'ana@empresa.com', 'password' => Str::password(16)])->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => 'ninguem@empresa.com', 'password' => $pw])->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => 'ana@empresa.com', 'password' => $pw])->assertOk();
        $this->postJson('/api/v1/auth/logout')->assertNoContent();

        $failed = AuditEvent::query()->where('action', 'auth.login_failed')->orderBy('id')->get();
        $this->assertCount(2, $failed);
        $this->assertSame('system', $failed[0]->actor_type);
        $this->assertSame((string) $ana->id, $failed[0]->resource_id);
        $this->assertSame('ninguem@empresa.com', $failed[1]->metadata['email']);
        $this->assertNull($failed[1]->resource_id);

        $login = AuditEvent::query()->where('action', 'auth.login')->firstOrFail();
        $this->assertSame($ana->id, $login->actor_id);
        $this->assertSame('password', $login->metadata['method']);
        $this->assertNotNull($login->ip);
        $this->assertTrue(AuditEvent::query()->where('action', 'auth.logout')->where('actor_id', $ana->id)->exists());
        // O "último acesso" muda a cada login e não vira alteração do usuário.
        $this->assertFalse(AuditEvent::query()->where('action', 'user.updated')->where('resource_id', (string) $ana->id)->exists());
    }

    public function test_only_the_superadmin_sees_the_audit_screen_and_the_history(): void
    {
        $admin = User::factory()->administrator()->create();
        $role = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => []]);

        $this->actingAs($admin)->getJson('/api/v1/resources/auditoria')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/v1/audit/history/role/'.$role->id)->assertForbidden();
        $this->actingAs($admin)->getJson('/api/v1/resources/perfis/'.$role->id)->assertOk()->assertJsonPath('data.history', null);

        $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria')->assertOk();
        $this->actingAs($this->super)->getJson('/api/v1/resources/perfis/'.$role->id)
            ->assertJsonPath('data.history', ['type' => 'role', 'id' => (string) $role->id]);
        $this->actingAs($this->super)->getJson('/api/v1/audit/history/role/'.$role->id)->assertOk()
            ->assertJsonPath('data.0.action', 'Perfil: criação')
            ->assertJsonPath('all', '/plataforma/auditoria?situacao=todos&tipo=role&registro='.$role->id);

        // Não é permissão de perfil: não aparece no catálogo.
        $this->assertNotContains('system.panel', Permission::query()->pluck('name')->all());
    }

    public function test_the_list_filters_by_record_person_and_access(): void
    {
        $a = Role::query()->create(['key' => 'a', 'name' => 'Perfil A', 'permissions' => []]);
        Role::query()->create(['key' => 'b', 'name' => 'Perfil B', 'permissions' => []]);
        $this->actingAs($this->super)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'Caio', 'email' => 'caio@empresa.com', 'role_id' => $a->id])->assertOk();

        $byRecord = $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria?situacao=todos&tipo=role&registro='.$a->id)->assertOk();
        $this->assertSame(1, $byRecord->json('meta.total'));
        $this->assertSame('Perfil A', $byRecord->json('data.0.resource.text'));

        $byPerson = $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria?situacao=todos&pessoa='.$this->super->id)->assertOk();
        $this->assertSame(['Usuário: criação'], collect($byPerson->json('data'))->pluck('action')->all());

        $this->assertSame(0, $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria?situacao=acessos')->json('meta.total'));

        $this->postJson('/api/v1/auth/login', ['email' => 'caio@empresa.com', 'password' => Str::password(16)])->assertUnprocessable();
        $access = $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria?situacao=acessos')->assertOk();
        $this->assertSame('Tentativa de entrar recusada', $access->json('data.0.action'));
    }

    public function test_events_cannot_be_changed_and_old_ones_are_pruned(): void
    {
        Role::query()->create(['key' => 'a', 'name' => 'A', 'permissions' => []]);
        $event = AuditEvent::query()->firstOrFail();

        try {
            $event->update(['action' => 'outra']);
            $this->fail('Alterou um evento da auditoria.');
        } catch (LogicException) {
        }

        AuditEvent::query()->whereKey($event->id)->toBase()->update(['occurred_at' => now()->subDays(400)]);
        $this->artisan('model:prune', ['--model' => [AuditEvent::class]])->assertSuccessful();
        $this->assertFalse(AuditEvent::query()->whereKey($event->id)->exists());
    }

    public function test_exporting_a_list_is_recorded(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->get('/api/v1/resources/usuarios/export?formato=csv&busca=ana')->assertOk()->streamedContent();

        $event = AuditEvent::query()->where('action', 'resource.exported')->firstOrFail();
        $this->assertSame('Usuários', $event->metadata['resource']);
        $this->assertSame('ana', $event->metadata['filters']['busca']);
    }
}
