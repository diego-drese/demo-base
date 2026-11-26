<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Mail\AccessLinkMail;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Bloco 6: o super administrador (ADR-019). O MFA obrigatório dele chega no bloco 7. */
final class SuperadminTest extends TestCase
{
    use RefreshDatabase;

    public function test_make_superadmin_creates_the_person_without_password_and_sends_the_link(): void
    {
        Mail::fake();

        $this->artisan('users:create-superadmin', ['email' => 'Tec@Empresa.com', '--name' => 'Equipe Técnica'])->assertSuccessful()->expectsOutputToContain('/acesso/');

        $user = User::query()->where('email', 'tec@empresa.com')->firstOrFail();
        $this->assertTrue($user->is_superadmin);
        $this->assertSame('Equipe Técnica', $user->name);
        $this->assertFalse($user->hasPassword());
        Mail::assertQueued(AccessLinkMail::class, fn (AccessLinkMail $mail) => $mail->hasTo('tec@empresa.com') && $mail->firstAccess);
    }

    public function test_superadmin_passes_every_permission_even_without_a_role(): void
    {
        $super = User::factory()->create(['role_id' => null]);
        $super->forceFill(['is_superadmin' => true])->save();

        $this->actingAs($super)->getJson('/api/v1/resources/perfis')->assertOk();
        $this->actingAs($super)->getJson('/api/v1/auth/me')->assertJsonPath('data.permissions', ['*'])->assertJsonPath('data.user.is_superadmin', true);
    }

    public function test_only_the_superadmin_sees_the_system_panel_not_even_the_administrator(): void
    {
        $admin = User::factory()->administrator()->create();
        $super = User::factory()->create();
        $super->forceFill(['is_superadmin' => true])->save();

        $this->assertFalse(Gate::forUser($admin)->allows('system.panel'));
        $this->assertTrue(Gate::forUser($super)->allows('system.panel'));
        $this->assertFalse(Gate::forUser($admin)->allows('viewHorizon'));
        $this->assertTrue(Gate::forUser($super)->allows('viewHorizon'));
        $this->actingAs($admin)->get('/horizon')->assertForbidden();
        $this->actingAs($super)->get('/horizon')->assertOk();
    }

    public function test_only_a_superadmin_creates_or_removes_another(): void
    {
        Mail::fake();
        $admin = User::factory()->administrator()->create();
        $super = User::factory()->create();
        $super->forceFill(['is_superadmin' => true])->save();
        $role = Role::query()->create(['key' => 'equipe', 'name' => 'Equipe', 'permissions' => []]);

        $adminForm = collect(collect($this->actingAs($admin)->getJson('/api/v1/resources/usuarios')->json('meta.actions'))->firstWhere('key', 'novo')['fields']);
        $this->assertNull($adminForm->firstWhere('key', 'is_superadmin'));
        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'X', 'email' => 'x@empresa.com', 'role_id' => $role->id, 'is_superadmin' => true])->assertOk();
        $this->assertFalse(User::query()->where('email', 'x@empresa.com')->firstOrFail()->is_superadmin);

        $superForm = collect(collect($this->actingAs($super)->getJson('/api/v1/resources/usuarios')->json('meta.actions'))->firstWhere('key', 'novo')['fields']);
        $this->assertNotNull($superForm->firstWhere('key', 'is_superadmin'));
        $this->actingAs($super)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'Y', 'email' => 'y@empresa.com', 'role_id' => $role->id, 'is_superadmin' => true])->assertOk();
        $this->assertTrue(User::query()->where('email', 'y@empresa.com')->firstOrFail()->is_superadmin);

        $this->actingAs($super)->postJson('/api/v1/resources/usuarios/actions/editar', ['ids' => [$super->id], 'name' => $super->name, 'email' => $super->email, 'role_id' => $role->id, 'active' => true, 'is_superadmin' => false])
            ->assertUnprocessable()->assertJsonPath('message', 'Você não pode tirar de si mesmo o super administrador.');
    }
}
