<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Bloco 4: entrar com senha, sair, "quem sou eu" e quem foi desativado. */
final class LoginTest extends TestCase
{
    use RefreshDatabase;

    /** Senhas de teste geradas na hora: nada que pareça senha fica escrito no repositório. */
    private string $pw;

    private string $wrong;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pw = Str::password(16);
        $this->wrong = Str::password(16);
    }

    public function test_login_with_the_right_password_opens_the_session(): void
    {
        $user = User::factory()->create(['email' => 'ana@empresa.com', 'password' => $this->pw]);

        $this->postJson('/api/v1/auth/login', ['email' => 'Ana@Empresa.com ', 'password' => $this->pw])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'ana@empresa.com')
            ->assertJsonPath('data.permissions', [])
            ->assertJsonPath('data.product.name', config('app.name'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()?->last_login_at);
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.user.id', $user->id);
    }

    public function test_wrong_password_unknown_email_inactive_and_first_access_get_the_same_answer(): void
    {
        User::factory()->create(['email' => 'ana@empresa.com', 'password' => $this->pw]);
        User::factory()->inactive()->create(['email' => 'inativo@empresa.com', 'password' => $this->pw]);
        User::factory()->withoutPassword()->create(['email' => 'novo@empresa.com']);

        foreach ([['ana@empresa.com', $this->wrong], ['ninguem@empresa.com', $this->pw], ['inativo@empresa.com', $this->pw], ['novo@empresa.com', $this->wrong]] as [$email, $attempt]) {
            $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $attempt])
                ->assertUnprocessable()->assertJsonPath('errors.email.0', 'E-mail ou senha incorretos.');
        }
        $this->assertGuest();
    }

    public function test_too_many_attempts_are_slowed_down(): void
    {
        User::factory()->create(['email' => 'ana@empresa.com', 'password' => $this->pw]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'ana@empresa.com', 'password' => $this->wrong])->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'ana@empresa.com', 'password' => $this->pw])->assertStatus(429);
    }

    public function test_logout_closes_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_who_is_deactivated_is_sent_out_on_the_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/v1/auth/me')->assertOk();

        $user->update(['active' => false]);

        $this->actingAs($user)->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'session_ended');
    }

    public function test_me_needs_a_session(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
