<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Mail\SessionReportedMail;
use App\Domain\Identity\Mfa;
use App\Domain\Identity\Models\DeviceSession;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Notifications\Mail\NotificationMail;
use App\Domain\Notifications\Models\Notification;
use App\Http\Middleware\EnsureMfaCompleted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Bloco 7: MFA (obrigatório para super administrador e perfil que exige) e sessões por aparelho, com "Não fui eu".
 * O app chama a API como SPA (sessão por cookie): os testes mandam a origem do app para o Sanctum abrir a sessão.
 */
final class MfaAndSessionsTest extends TestCase
{
    use RefreshDatabase;

    private string $pw;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->pw = Str::password(16);
        $this->withHeader('Origin', 'http://'.explode(',', (string) config('sanctum.stateful')[0] ?? 'localhost')[0]);
    }

    private function superadmin(): User
    {
        $user = User::factory()->create(['email' => 'tec@empresa.com', 'password' => $this->pw]);
        $user->forceFill(['is_superadmin' => true])->save();

        return $user;
    }

    /** Uma sessão "de verdade" (como depois do login): a sessão do aparelho + a marca do guard na sessão do Laravel. */
    private function loggedSession(User $user, array $extra = []): DeviceSession
    {
        $device = DeviceSession::query()->create([
            'user_type' => 'user', 'user_id' => $user->id, 'device_id' => (string) Str::uuid(), 'device_label' => 'Chrome no macOS',
            'ip' => '127.0.0.1', 'expires_at' => now()->addDays(30),
        ]);
        $this->actingAs($user)->withSession([Auth::guard('web')->getName() => $user->id, DeviceSessions::SESSION_KEY => $device->id, ...$extra]);

        return $device;
    }

    public function test_the_superadmin_must_configure_mfa_before_anything_else(): void
    {
        $super = $this->superadmin();
        $this->loggedSession($super);

        $this->getJson('/api/v1/resources/usuarios')->assertForbidden()->assertJsonPath('code', 'mfa_setup_required');
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.mfa', ['required' => true, 'enabled' => false, 'passed' => false]);

        $setup = $this->postJson('/api/v1/auth/mfa/setup')->assertOk();
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $setup->json('data.qr_svg'));
        $this->postJson('/api/v1/auth/mfa/confirm', ['code' => '000000'])->assertUnprocessable()->assertJsonValidationErrors('code');

        $code = app(Google2FA::class)->getCurrentOtp($setup->json('data.secret'));
        $codes = $this->postJson('/api/v1/auth/mfa/confirm', ['code' => $code])->assertOk()->json('data.recovery_codes');
        $this->assertCount(8, $codes);
        $this->getJson('/api/v1/resources/usuarios')->assertOk();

        $fresh = $super->fresh();
        $this->assertNotSame($setup->json('data.secret'), $fresh->getRawOriginal('two_factor_secret'), 'O segredo fica cifrado no banco.');
        $this->assertNotContains($codes[0], $fresh->two_factor_recovery_codes, 'Dos códigos, só o hash fica no banco.');
    }

    public function test_with_mfa_on_each_new_session_asks_the_code_and_a_recovery_code_works_once(): void
    {
        $super = $this->superadmin();
        $secret = app(Google2FA::class)->generateSecretKey(32);
        $super->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => [hash('sha256', 'AAAAA-BBBBB')]])->save();
        $this->loggedSession($super);

        $this->getJson('/api/v1/resources/usuarios')->assertForbidden()->assertJsonPath('code', 'mfa_required');
        $this->postJson('/api/v1/auth/mfa/verify', ['code' => 'aaaaa-bbbbb'])->assertOk();
        $this->getJson('/api/v1/resources/usuarios')->assertOk();

        $this->postJson('/api/v1/auth/mfa/verify', ['code' => 'AAAAA-BBBBB'])->assertUnprocessable();
    }

    public function test_a_new_login_asks_the_code_even_if_this_browser_had_passed_it_before(): void
    {
        $super = $this->superadmin();
        $super->forceFill(['two_factor_secret' => app(Google2FA::class)->generateSecretKey(32), 'two_factor_confirmed_at' => now()])->save();
        // O navegador ainda guarda a sessão de um login anterior em que o código foi informado.
        $this->withSession([Mfa::SESSION_PASSED => now()->toIso8601String()]);

        $this->postJson('/api/v1/auth/login', ['email' => 'tec@empresa.com', 'password' => $this->pw])->assertOk()
            ->assertJsonPath('data.mfa.passed', false);
        $this->getJson('/api/v1/resources/usuarios')->assertForbidden()->assertJsonPath('code', 'mfa_required');
    }

    public function test_the_administrator_can_require_mfa_from_one_person_and_the_superadmin_always_has_it(): void
    {
        $admin = User::factory()->administrator()->create();
        $role = Role::query()->create(['key' => 'equipe', 'name' => 'Equipe', 'permissions' => []]);

        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/novo', ['name' => 'Bia', 'email' => 'bia@empresa.com', 'role_id' => $role->id, 'requires_mfa' => true])->assertOk();
        $bia = User::query()->where('email', 'bia@empresa.com')->firstOrFail();
        $this->assertTrue($bia->requiresMfa());
        $this->actingAs($bia)->getJson('/api/v1/auth/me')->assertJsonPath('data.mfa.required', true);

        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/editar', ['ids' => [$bia->id], 'name' => 'Bia', 'email' => 'bia@empresa.com', 'role_id' => $role->id, 'home_path' => '/', 'active' => true, 'requires_mfa' => false])->assertOk();
        $this->assertFalse($bia->fresh()->requiresMfa());

        // Super administrador: no formulário, só o aviso de que é obrigatória (não dá para desmarcar).
        $super = $this->superadmin();
        $fields = collect(collect($this->actingAs($admin)->getJson('/api/v1/resources/usuarios/'.$super->id)->json('data.actions'))->firstWhere('key', 'editar')['fields'])->pluck('key');
        $this->assertNotContains('requires_mfa', $fields->all());
        $this->assertTrue($super->requiresMfa());
    }

    public function test_a_role_that_requires_mfa_and_who_is_obliged_cannot_turn_it_off(): void
    {
        $role = Role::query()->create(['key' => 'financeiro', 'name' => 'Financeiro', 'requires_mfa' => true, 'permissions' => []]);
        $person = User::factory()->create(['role_id' => $role->id]);
        $this->assertTrue(app(Mfa::class)->required($person));

        $free = User::factory()->create();
        $secret = app(Google2FA::class)->generateSecretKey(32);
        $free->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $this->loggedSession($free, [Mfa::SESSION_PASSED => now()->toIso8601String()]);
        $this->postJson('/api/v1/auth/mfa/disable', ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertOk();
        $this->assertFalse(app(Mfa::class)->enabled($free->fresh()));

        $super = $this->superadmin();
        $superSecret = app(Google2FA::class)->generateSecretKey(32);
        $super->forceFill(['two_factor_secret' => $superSecret, 'two_factor_confirmed_at' => now()])->save();
        $this->loggedSession($super, [Mfa::SESSION_PASSED => now()->toIso8601String()]);
        $this->postJson('/api/v1/auth/mfa/disable', ['code' => app(Google2FA::class)->getCurrentOtp($superSecret)])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', 'Para você a verificação em duas etapas é obrigatória.');
    }

    public function test_login_opens_a_device_session_and_a_new_device_notifies_with_not_me(): void
    {
        $user = User::factory()->create(['name' => 'Ana', 'email' => 'ana@empresa.com', 'password' => $this->pw]);

        $this->postJson('/api/v1/auth/login', ['email' => 'ana@empresa.com', 'password' => $this->pw])->assertOk();
        $this->assertSame(1, DeviceSession::query()->where('user_id', $user->id)->count());
        $this->assertSame(0, Notification::query()->count());

        // Outro aparelho (sem o cookie do primeiro).
        $this->postJson('/api/v1/auth/login', ['email' => 'ana@empresa.com', 'password' => $this->pw])->assertOk();
        // Aparelho novo: notificação no sino e por e-mail (tipo crítico: sai na hora), com o botão "Não fui eu".
        $notification = Notification::query()->where('type', 'security.new_device')->where('recipient_id', $user->id)->sole();
        $url = $notification->url;
        Mail::assertSent(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo('ana@empresa.com') && $mail->actionLabel === 'Não fui eu' && $mail->url === $url);
        $this->assertStringStartsWith(config('app.frontend_url').'/nao-fui-eu/', $url);

        $admin = User::factory()->administrator()->create(['email' => 'admin@empresa.com']);
        $token = basename((string) $url);
        $this->getJson("/api/v1/auth/not-me/{$token}")->assertOk()->assertJsonPath('data.active', true);
        $this->postJson("/api/v1/auth/not-me/{$token}")->assertOk();
        $this->postJson("/api/v1/auth/not-me/{$token}")->assertUnprocessable();

        $reported = DeviceSession::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame('not_me', $reported->revoked_reason);
        Mail::assertQueued(SessionReportedMail::class, fn (SessionReportedMail $mail) => $mail->hasTo($admin->email));
    }

    public function test_a_closed_device_session_logs_out_on_the_next_request(): void
    {
        $user = User::factory()->create();
        $device = $this->loggedSession($user);
        $this->getJson('/api/v1/auth/me')->assertOk();

        $device->forceFill(['revoked_at' => now(), 'revoked_reason' => 'admin'])->save();

        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'session_ended');
    }

    public function test_my_devices_close_one_or_the_others_and_changing_the_password_closes_the_others(): void
    {
        $user = User::factory()->create(['password' => $this->pw]);
        $other = DeviceSession::query()->create(['user_type' => 'user', 'user_id' => $user->id, 'device_id' => (string) Str::uuid(), 'device_label' => 'Safari no iPhone', 'expires_at' => now()->addDays(30)]);
        $current = $this->loggedSession($user);

        $list = $this->getJson('/api/v1/me/sessions')->assertOk()->json('data');
        $this->assertCount(2, $list);
        $this->assertTrue(collect($list)->firstWhere('id', $current->id)['current']);

        $this->deleteJson('/api/v1/me/sessions/'.$other->id)->assertOk();
        $this->assertNotNull($other->fresh()?->revoked_at);

        $third = DeviceSession::query()->create(['user_type' => 'user', 'user_id' => $user->id, 'device_id' => (string) Str::uuid(), 'device_label' => 'Firefox no Windows', 'expires_at' => now()->addDays(30)]);
        $newPw = Str::password(16);
        $this->putJson('/api/v1/me/password', ['current_password' => Str::password(16), 'password' => $newPw, 'password_confirmation' => $newPw])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/api/v1/me/password', ['current_password' => $this->pw, 'password' => $newPw, 'password_confirmation' => $newPw])->assertOk()->assertJsonPath('data.other_sessions_closed', 1);
        $this->assertNotNull($third->fresh()?->revoked_at);
        $this->assertNull($current->fresh()?->revoked_at);
    }

    public function test_the_administrator_closes_someones_sessions_and_deactivating_closes_them_too(): void
    {
        $admin = User::factory()->administrator()->create();
        $person = User::factory()->create();
        $one = DeviceSession::query()->create(['user_type' => 'user', 'user_id' => $person->id, 'device_id' => (string) Str::uuid(), 'device_label' => 'Chrome no Windows', 'expires_at' => now()->addDays(30)]);

        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/encerrar-sessoes', ['ids' => [$person->id]])->assertOk()->assertJsonPath('data.message', 'Sessões encerradas: 1.');
        $this->assertSame('admin', $one->fresh()?->revoked_reason);

        $two = DeviceSession::query()->create(['user_type' => 'user', 'user_id' => $person->id, 'device_id' => (string) Str::uuid(), 'device_label' => 'Chrome no Windows', 'expires_at' => now()->addDays(30)]);
        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/desativar', ['ids' => [$person->id]])->assertOk();
        $this->assertSame('deactivated', $two->fresh()?->revoked_reason);
    }

    public function test_only_the_superadmin_resets_someones_mfa(): void
    {
        $admin = User::factory()->administrator()->create();
        $super = $this->superadmin();
        $person = User::factory()->create();
        $person->forceFill(['two_factor_secret' => 'X', 'two_factor_confirmed_at' => now()])->save();

        $this->assertNotContains('zerar-mfa', array_column($this->actingAs($admin)->getJson('/api/v1/resources/usuarios/'.$person->id)->json('data.actions'), 'key'));
        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/zerar-mfa', ['ids' => [$person->id]])->assertForbidden();

        $this->withoutMiddleware(EnsureMfaCompleted::class);
        $this->actingAs($super)->postJson('/api/v1/resources/usuarios/actions/zerar-mfa', ['ids' => [$person->id]])->assertOk();
        $this->assertFalse(app(Mfa::class)->enabled($person->fresh()));
    }
}
