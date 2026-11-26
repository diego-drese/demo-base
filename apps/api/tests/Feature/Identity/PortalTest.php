<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Mail\AccessLinkMail;
use App\Domain\Identity\Models\DeviceSession;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditEvent;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Bloco 11: o portal do cliente (ADR-007/025). Tabela, guard e app próprios; o mesmo molde de login da equipe. */
final class PortalTest extends TestCase
{
    use RefreshDatabase;

    private string $pw;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->pw = Str::password(16);
        config(['app.portal_url' => 'http://portal.teste.localhost']);
    }

    public function test_a_client_logs_in_on_the_portal_and_never_passes_on_the_team_side(): void
    {
        $client = PortalUser::factory()->create(['email' => 'cliente@empresa.com', 'password' => $this->pw]);

        $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@empresa.com', 'password' => $this->pw])->assertOk()
            ->assertJsonPath('data.user.id', $client->id)
            ->assertJsonPath('data.role', null)
            ->assertJsonPath('data.permissions', [])
            ->assertJsonPath('data.mfa.required', false);
        $this->assertAuthenticatedAs($client, 'portal');

        $this->getJson('/api/v1/portal/auth/me')->assertOk();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        // As datas da sessão saem no fuso da instalação (antes vinham do padrão do MySQL, em UTC: 3 h adiantadas).
        $device = DeviceSession::query()->latest('id')->firstOrFail();
        $this->assertLessThan(120, abs($device->created_at->diffInSeconds(now())));
        $this->assertLessThan(120, abs(Carbon::parse(DB::selectOne('select now() as n')->n)->diffInSeconds(now())));
        $this->getJson('/api/v1/resources/usuarios')->assertUnauthorized();
        $this->assertSame('portal_user', AuditEvent::query()->where('action', 'auth.login')->firstOrFail()->actor_type);
    }

    public function test_the_team_never_passes_on_the_portal_and_each_login_only_finds_its_own_people(): void
    {
        $member = User::factory()->create(['email' => 'equipe@empresa.com', 'password' => $this->pw]);

        // O e-mail da equipe não existe no portal (e o contrário).
        $this->postJson('/api/v1/portal/auth/login', ['email' => 'equipe@empresa.com', 'password' => $this->pw])->assertUnprocessable();
        $this->actingAs($member)->getJson('/api/v1/portal/auth/me')->assertUnauthorized();

        PortalUser::factory()->create(['email' => 'cliente@empresa.com', 'password' => $this->pw]);
        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/login', ['email' => 'cliente@empresa.com', 'password' => $this->pw])->assertUnprocessable();
    }

    public function test_every_portal_route_that_needs_login_uses_the_portal_guard(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with((string) $route->getName(), 'portal.')) {
                continue;
            }
            $this->assertNotContains('auth:sanctum', $route->gatherMiddleware(), $route->uri());
        }
    }

    public function test_the_team_registers_a_client_who_gets_the_portal_link_and_chooses_the_password(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->postJson('/api/v1/resources/clientes-portal/actions/novo', ['name' => 'Carla Cliente', 'email' => 'Carla@Cliente.com', 'phone' => '51999998888'])->assertOk();

        $client = PortalUser::query()->where('email', 'carla@cliente.com')->firstOrFail();
        $this->assertFalse($client->hasPassword());
        $url = null;
        Mail::assertQueued(AccessLinkMail::class, function (AccessLinkMail $mail) use (&$url) {
            $url = $mail->url;

            return $mail->hasTo('carla@cliente.com') && $mail->firstAccess;
        });
        $this->assertStringStartsWith('http://portal.teste.localhost/acesso/', (string) $url);
        $token = basename((string) $url);

        // O link do portal não abre do lado da equipe, e continua valendo.
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/access/'.$token)->assertUnprocessable();
        $this->postJson('/api/v1/auth/access/'.$token, ['password' => $this->pw, 'password_confirmation' => $this->pw])->assertUnprocessable();

        $this->getJson('/api/v1/portal/auth/access/'.$token)->assertOk()->assertJsonPath('data.first_access', true);
        $this->postJson('/api/v1/portal/auth/access/'.$token, ['password' => $this->pw, 'password_confirmation' => $this->pw])->assertOk()
            ->assertJsonPath('data.user.email', 'carla@cliente.com');
        $this->assertTrue($client->fresh()->hasPassword());
        $this->assertAuthenticatedAs($client, 'portal');
    }

    public function test_asking_for_a_link_on_the_portal_only_reaches_portal_clients(): void
    {
        User::factory()->create(['email' => 'equipe@empresa.com']);
        PortalUser::factory()->create(['email' => 'cliente@empresa.com']);

        $this->postJson('/api/v1/portal/auth/access-link', ['email' => 'equipe@empresa.com'])->assertStatus(202);
        Mail::assertNothingQueued();

        $this->postJson('/api/v1/portal/auth/access-link', ['email' => 'cliente@empresa.com'])->assertStatus(202);
        Mail::assertQueued(AccessLinkMail::class, fn (AccessLinkMail $mail) => str_starts_with($mail->url, 'http://portal.teste.localhost/acesso/'));
    }

    public function test_mfa_is_optional_on_the_portal_and_once_on_the_next_login_asks_the_code(): void
    {
        PortalUser::factory()->create(['email' => 'cliente@empresa.com', 'password' => $this->pw]);
        // Como o navegador no portal: o Sanctum só abre sessão para os endereços de SANCTUM_STATEFUL_DOMAINS.
        $this->withHeader('Referer', 'http://'.collect(config('sanctum.stateful'))->first().'/');
        $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@empresa.com', 'password' => $this->pw])->assertOk();

        $secret = $this->postJson('/api/v1/portal/auth/mfa/setup')->assertOk()->json('data.secret');
        $this->postJson('/api/v1/portal/auth/mfa/confirm', ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertOk();
        $this->postJson('/api/v1/portal/auth/logout')->assertNoContent();

        $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@empresa.com', 'password' => $this->pw])->assertOk()->assertJsonPath('data.mfa.passed', false);
        $this->putJson('/api/v1/portal/me/password', [])->assertForbidden()->assertJsonPath('code', 'mfa_required');
    }

    public function test_my_profile_on_the_portal_changes_name_password_and_lists_devices(): void
    {
        $client = PortalUser::factory()->create(['email' => 'cliente@empresa.com', 'password' => $this->pw]);
        $this->postJson('/api/v1/portal/auth/login', ['email' => 'cliente@empresa.com', 'password' => $this->pw])->assertOk();

        $this->postJson('/api/v1/portal/me/profile', ['name' => 'Cliente Novo Nome'])->assertOk()->assertJsonPath('data.user.name', 'Cliente Novo Nome');
        $this->assertCount(1, $this->getJson('/api/v1/portal/me/sessions')->json('data'));
        $new = Str::password(16);
        $this->putJson('/api/v1/portal/me/password', ['current_password' => $this->pw, 'password' => $new, 'password_confirmation' => $new])->assertOk();
        $this->assertTrue(Hash::check($new, (string) $client->fresh()->password));
        $this->assertSame('Cliente Novo Nome', $client->fresh()->name);
    }

    public function test_blocking_a_client_logs_them_out_and_is_audited(): void
    {
        $admin = User::factory()->administrator()->create();
        $client = PortalUser::factory()->create();

        $this->actingAs($admin)->postJson('/api/v1/resources/clientes-portal/actions/desativar', ['ids' => [$client->id]])->assertOk();

        $this->assertFalse($client->fresh()->active);
        $event = AuditEvent::query()->where('action', 'portal_user.updated')->where('resource_id', (string) $client->id)->firstOrFail();
        $this->assertSame(['active' => false], $event->changes['after']);
        $this->actingAs($client->fresh(), 'portal')->getJson('/api/v1/portal/auth/me')->assertUnauthorized();
    }

    public function test_the_clients_screen_needs_its_own_permission(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->getJson('/api/v1/resources/clientes-portal')->assertForbidden();
        $this->assertContains('portal_users.manage', Permission::query()->pluck('name')->all());
    }

    public function test_google_is_off_by_default(): void
    {
        $this->getJson('/api/v1/portal/auth/options')->assertOk()->assertJsonPath('data.google', null);
        $this->get('/api/v1/portal/auth/google/redirect')->assertNotFound();
    }

    public function test_google_only_lets_in_an_existing_client_and_links_the_account(): void
    {
        config(['services.google.enabled' => true, 'services.google.client_id' => 'id-de-teste']);
        $this->getJson('/api/v1/auth/options')->assertJsonPath('data.google', null);
        $this->getJson('/api/v1/portal/auth/options')->assertJsonPath('data.google', '/api/v1/portal/auth/google/redirect');
        $client = PortalUser::factory()->create(['email' => 'cliente@gmail.com', 'password' => null]);

        $this->fakeGoogle(['g-123', 'Cliente@Gmail.com'], ['g-999', 'desconhecido@gmail.com']);
        $this->get('/api/v1/portal/auth/google/callback')->assertRedirect('http://portal.teste.localhost/');
        $this->assertSame('g-123', $client->fresh()->google_id);
        $this->assertAuthenticatedAs($client, 'portal');

        Auth::forgetGuards();
        $response = $this->get('/api/v1/portal/auth/google/callback');
        $this->assertStringStartsWith('http://portal.teste.localhost/entrar?erro=', (string) $response->headers->get('Location'));
        $this->assertSame(1, PortalUser::query()->count(), 'Google não cria cadastro.');
    }

    /** @param array{0: string, 1: string} ...$accounts a volta do Google, uma por chamada */
    private function fakeGoogle(array ...$accounts): void
    {
        $users = array_map(fn (array $one) => (new GoogleUser)->setRaw(['email_verified' => true])->map(['id' => $one[0], 'email' => $one[1], 'name' => 'Alguém']), $accounts);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn(...$users);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }
}
