<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bloco 6: a tela de Perfis e as regras do domínio por trás dela. */
final class RolesScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrator()->create();
    }

    public function test_the_form_brings_the_catalog_grouped(): void
    {
        $new = collect($this->actingAs($this->admin)->getJson('/api/v1/resources/perfis')->assertOk()->json('meta.actions'))->firstWhere('key', 'novo');
        $field = collect($new['fields'])->firstWhere('key', 'permissions');

        $this->assertSame('checkbox_groups', $field['type']);
        $group = collect($field['groups'])->firstWhere('label', 'Administração');
        $this->assertContains(['value' => 'users.view', 'label' => 'Ver usuários'], $group['options']);
    }

    public function test_create_a_role_and_who_has_it_gets_exactly_those_permissions(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/resources/perfis/actions/novo', ['name' => 'Atendimento', 'requires_mfa' => true, 'permissions' => ['users.view']])
            ->assertOk();
        $role = Role::query()->where('name', 'Atendimento')->firstOrFail();
        $this->assertSame('atendimento', $role->key);
        $this->assertSame(['users.view'], $role->permissions);
        $this->assertTrue($role->requires_mfa);

        $person = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($person)->getJson('/api/v1/auth/me')->assertJsonPath('data.permissions', ['users.view']);
        $this->actingAs($person)->getJson('/api/v1/resources/usuarios')->assertOk();
        $this->actingAs($person)->getJson('/api/v1/resources/perfis')->assertForbidden();
        $this->actingAs($person)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'X', 'email' => 'x@x.com', 'role_id' => $role->id])->assertForbidden();
    }

    public function test_unknown_permissions_and_repeated_names_are_refused(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/resources/perfis/actions/novo', ['name' => 'X', 'permissions' => ['inventada.coisa']])
            ->assertUnprocessable()->assertJsonValidationErrors('permissions.0');
        $this->actingAs($this->admin)->postJson('/api/v1/resources/perfis/actions/novo', ['name' => 'Administrador', 'permissions' => []])
            ->assertUnprocessable()->assertJsonPath('message', 'Já existe um perfil com este nome.');
    }

    public function test_the_administrator_role_cannot_be_edited_or_deleted(): void
    {
        $administrator = Role::administrator();

        $actions = array_column($this->actingAs($this->admin)->getJson('/api/v1/resources/perfis/'.$administrator->id)->json('data.actions'), 'key');
        $this->assertSame([], $actions);
        // Editar nem aparece para ele: pedir direto à API dá 403.
        $this->actingAs($this->admin)->postJson('/api/v1/resources/perfis/actions/editar', ['ids' => [$administrator->id], 'name' => 'Chefe', 'permissions' => []])
            ->assertForbidden();
        $this->actingAs($this->admin)->postJson('/api/v1/resources/perfis/actions/excluir', ['ids' => [$administrator->id]])->assertUnprocessable();
        $this->assertSame('Administrador', $administrator->fresh()?->name);
    }

    public function test_a_role_in_use_cannot_be_deleted_and_an_unused_one_can(): void
    {
        $used = Role::query()->create(['key' => 'usado', 'name' => 'Usado', 'permissions' => []]);
        $free = Role::query()->create(['key' => 'livre', 'name' => 'Livre', 'permissions' => []]);
        User::factory()->create(['role_id' => $used->id]);

        $row = collect($this->actingAs($this->admin)->getJson('/api/v1/resources/perfis')->json('data'))->firstWhere('id', $used->id);
        $this->assertSame(['text' => 1, 'to' => '/administracao/usuarios?situacao=todos&perfil='.$used->id], $row['users_count']);

        $this->actingAs($this->admin)->postJson('/api/v1/resources/perfis/actions/excluir', ['ids' => [$used->id]])->assertUnprocessable();
        $this->actingAs($this->admin)->postJson('/api/v1/resources/perfis/actions/excluir', ['ids' => [$free->id]])->assertOk();
        $this->assertModelMissing($free);
    }
}
