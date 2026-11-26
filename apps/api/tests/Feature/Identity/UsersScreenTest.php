<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Mail\AccessLinkMail;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Bloco 5: a tela de Usuários (Resource) e as regras do domínio Identity por trás dela. */
final class UsersScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Role $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        $this->admin = User::factory()->administrator()->create(['name' => 'Admin', 'email' => 'admin@empresa.com']);
        $this->staff = Role::query()->create(['key' => 'equipe', 'name' => 'Equipe', 'permissions' => ['users.view']]);
    }

    public function test_only_who_has_the_permission_sees_the_screen_and_only_managers_change(): void
    {
        $viewer = User::factory()->create(['role_id' => $this->staff->id]);
        $nobody = User::factory()->create();

        $this->actingAs($nobody)->getJson('/api/v1/resources/usuarios')->assertForbidden();
        $actions = array_column($this->actingAs($viewer)->getJson('/api/v1/resources/usuarios')->assertOk()->json('meta.actions'), 'key');
        $this->assertSame([], $actions);
        $this->actingAs($viewer)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'X', 'email' => 'x@x.com', 'role_id' => $this->staff->id])->assertForbidden();

        $adminActions = array_column($this->actingAs($this->admin)->getJson('/api/v1/resources/usuarios')->json('meta.actions'), 'key');
        $this->assertSame(['novo', 'reenviar-acesso', 'encerrar-sessoes', 'desativar', 'reativar'], $adminActions);
    }

    public function test_the_list_shows_role_status_and_the_situations(): void
    {
        User::factory()->withoutPassword()->create(['name' => 'Bia', 'role_id' => $this->staff->id]);
        User::factory()->inactive()->create(['name' => 'Caio']);

        $list = $this->actingAs($this->admin)->getJson('/api/v1/resources/usuarios')->assertOk();

        $list->assertJsonPath('meta.situations', [
            ['key' => 'ativos', 'label' => 'Ativos', 'count' => 2],
            ['key' => 'primeiro-acesso', 'label' => 'Aguardando 1º acesso', 'count' => 1],
            ['key' => 'inativos', 'label' => 'Inativos', 'count' => 1],
            ['key' => 'todos', 'label' => 'Todos', 'count' => 3],
        ]);
        $this->assertSame(['Admin', 'Bia'], array_column(array_column($list->json('data'), 'name'), 'text'));
        $this->assertSame(['text' => 'Aguardando 1º acesso', 'tone' => 'warning'], $list->json('data.1.status'));
        $this->assertSame('Equipe', $list->json('data.1.role'));
    }

    public function test_new_user_is_born_without_password_and_gets_the_first_access_link(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/resources/usuarios/actions/novo', [
            'name' => 'Nova Pessoa', 'email' => 'Nova@Empresa.com', 'role_id' => (string) $this->staff->id, 'home_path' => '/administracao/usuarios',
        ])->assertOk()->assertJsonPath('data.message', 'Salvo.');

        $user = User::query()->where('email', 'nova@empresa.com')->firstOrFail();
        $this->assertFalse($user->hasPassword());
        $this->assertSame($this->staff->id, $user->role_id);
        $this->assertSame('/administracao/usuarios', $user->home_path);
        Mail::assertQueued(AccessLinkMail::class, fn (AccessLinkMail $mail) => $mail->hasTo('nova@empresa.com') && $mail->firstAccess);

        $this->actingAs($this->admin)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'Outra', 'email' => 'nova@empresa.com', 'role_id' => $this->staff->id])
            ->assertUnprocessable()->assertJsonPath('message', 'Já existe alguém com este e-mail.');
        $this->actingAs($this->admin)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'X', 'email' => 'x@empresa.com', 'role_id' => $this->staff->id, 'home_path' => '/inventada'])
            ->assertUnprocessable()->assertJsonValidationErrors('home_path');
    }

    public function test_photo_is_cut_square_in_two_sizes_and_served_only_to_who_is_logged_in(): void
    {
        $other = User::factory()->create(['role_id' => $this->staff->id]);

        $this->actingAs($this->admin)->post('/api/v1/resources/usuarios/actions/editar', [
            'ids' => [$other->id], 'name' => $other->name, 'email' => $other->email, 'role_id' => $this->staff->id, 'active' => '1',
            'avatar' => UploadedFile::fake()->image('foto.png', 400, 300),
        ], ['Accept' => 'application/json'])->assertOk();

        $other->refresh();
        $this->assertNotNull($other->avatar_updated_at);
        foreach ([64, 256] as $size) {
            [$width, $height] = getimagesizefromstring((string) Storage::disk('local')->get("avatars/{$other->id}/{$size}.webp"));
            $this->assertSame([$size, $size], [$width, $height]);
        }

        $url = $this->actingAs($this->admin)->getJson('/api/v1/resources/usuarios/'.$other->id)->json('data.sections.0.items.0.value');
        $this->assertStringStartsWith('/api/v1/avatars/'.$other->id.'/256?v=', $url);
        $this->actingAs($this->admin)->get($url)->assertOk()->assertHeader('content-type', 'image/webp');

        $this->actingAs($this->admin)->post('/api/v1/resources/usuarios/actions/editar', [
            'ids' => [$other->id], 'name' => $other->name, 'email' => $other->email, 'role_id' => $this->staff->id, 'active' => '1',
            'avatar' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonPath('message', 'A foto precisa ser JPG, PNG ou WEBP.');
    }

    public function test_nobody_deactivates_themselves_and_there_is_always_an_active_administrator(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/resources/usuarios/actions/desativar', ['ids' => [$this->admin->id]])
            ->assertUnprocessable()->assertJsonPath('message', 'Você não pode desativar a si mesmo.');
        $this->actingAs($this->admin)->postJson('/api/v1/resources/usuarios/actions/editar', ['ids' => [$this->admin->id], 'name' => 'Admin', 'email' => 'admin@empresa.com', 'role_id' => $this->staff->id, 'active' => true])
            ->assertUnprocessable()->assertJsonPath('message', 'Você não pode tirar de si mesmo o perfil Administrador.');

        $second = User::factory()->administrator()->create();
        $this->actingAs($second)->postJson('/api/v1/resources/usuarios/actions/desativar', ['ids' => [$this->admin->id]])->assertOk();
        $this->actingAs($second)->postJson('/api/v1/resources/usuarios/actions/reativar', ['ids' => [$this->admin->id]])->assertOk();

        $this->actingAs($second)->postJson('/api/v1/resources/usuarios/actions/editar', ['ids' => [$this->admin->id], 'name' => 'Admin', 'email' => 'admin@empresa.com', 'role_id' => $this->staff->id, 'active' => true])->assertOk();
        // Virou Equipe (só vê): a lista abre, mas sem nenhuma ação de alterar.
        $this->assertSame([], $this->actingAs($this->admin->fresh())->getJson('/api/v1/resources/usuarios')->assertOk()->json('meta.actions'));

        $third = User::factory()->create(['role_id' => $this->staff->id]);
        $this->actingAs($second)->postJson('/api/v1/resources/usuarios/actions/editar', ['ids' => [$third->id], 'name' => 'T', 'email' => $third->email, 'role_id' => Role::administrator()->id, 'active' => true])->assertOk();
        $this->actingAs($third->fresh())->postJson('/api/v1/resources/usuarios/actions/desativar', ['ids' => [$second->id]])->assertOk();
        $this->actingAs($third->fresh())->postJson('/api/v1/resources/usuarios/actions/editar', ['ids' => [$third->id], 'name' => 'T', 'email' => $third->email, 'role_id' => $this->staff->id, 'active' => true])
            ->assertUnprocessable();
    }

    public function test_resend_access_sends_a_new_link_and_deactivated_leaves_on_the_next_request(): void
    {
        $other = User::factory()->create(['role_id' => $this->staff->id, 'email' => 'bia@empresa.com']);

        $this->actingAs($this->admin)->postJson('/api/v1/resources/usuarios/actions/reenviar-acesso', ['ids' => [$other->id]])
            ->assertOk()->assertJsonPath('data.message', 'Link enviado para bia@empresa.com.');
        Mail::assertQueued(AccessLinkMail::class, fn (AccessLinkMail $mail) => $mail->hasTo('bia@empresa.com') && $mail->minutes === 1440);

        $this->actingAs($this->admin)->postJson('/api/v1/resources/usuarios/actions/desativar', ['ids' => [$other->id]])->assertOk();
        $this->actingAs($other->fresh())->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_me_brings_role_photo_home_page_and_permissions(): void
    {
        $viewer = User::factory()->create(['role_id' => $this->staff->id, 'home_path' => '/administracao/usuarios']);

        $this->actingAs($viewer)->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('data.role', ['key' => 'equipe', 'name' => 'Equipe'])
            ->assertJsonPath('data.permissions', ['users.view'])
            ->assertJsonPath('data.user.home_path', '/administracao/usuarios')
            ->assertJsonPath('data.user.avatar', null);
        $this->actingAs($this->admin)->getJson('/api/v1/auth/me')->assertJsonPath('data.permissions', ['*']);
    }

    public function test_make_admin_create_gives_the_administrator_role(): void
    {
        $this->artisan('users:create-admin', ['email' => 'chefe@empresa.com'])->assertSuccessful();

        $this->assertTrue(User::query()->where('email', 'chefe@empresa.com')->firstOrFail()->isAdministrator());
    }
}
