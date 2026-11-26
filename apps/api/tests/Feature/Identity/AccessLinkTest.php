<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Mail\AccessLinkMail;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Bloco 4: o link de uso único serve a primeiro acesso, esqueci a senha e entrar sem senha. */
final class AccessLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->pw = Str::password(16);
    }

    /** Senha de teste gerada na hora: nada que pareça senha fica escrito no repositório. */
    private string $pw;

    private function tokenSentTo(string $email): string
    {
        $token = null;
        Mail::assertQueued(AccessLinkMail::class, function (AccessLinkMail $mail) use ($email, &$token): bool {
            if (! $mail->hasTo($email)) {
                return false;
            }
            $token = basename($mail->url);

            return true;
        });

        return (string) $token;
    }

    public function test_forgot_password_sends_a_queued_link_to_the_front(): void
    {
        User::factory()->create(['name' => 'Ana', 'email' => 'ana@empresa.com']);

        $this->postJson('/api/v1/auth/access-link', ['email' => 'ana@empresa.com'])->assertAccepted()->assertJsonPath('data.minutes', 15);

        Mail::assertQueued(AccessLinkMail::class, fn (AccessLinkMail $mail) => $mail->hasTo('ana@empresa.com')
            && str_starts_with($mail->url, config('app.frontend_url').'/acesso/') && ! $mail->firstAccess && $mail->minutes === 15);
    }

    public function test_unknown_or_inactive_email_gets_the_same_answer_and_no_mail(): void
    {
        User::factory()->inactive()->create(['email' => 'inativo@empresa.com']);

        $this->postJson('/api/v1/auth/access-link', ['email' => 'ninguem@empresa.com'])->assertAccepted();
        $this->postJson('/api/v1/auth/access-link', ['email' => 'inativo@empresa.com'])->assertAccepted();

        Mail::assertNothingQueued();
    }

    public function test_first_access_requires_a_password_that_follows_the_rule_and_then_logs_in(): void
    {
        $user = User::factory()->withoutPassword()->create(['name' => 'Novo', 'email' => 'novo@empresa.com']);
        $this->postJson('/api/v1/auth/access-link', ['email' => 'novo@empresa.com']);
        $token = $this->tokenSentTo('novo@empresa.com');

        $this->getJson("/api/v1/auth/access/{$token}")->assertOk()
            ->assertJsonPath('data', ['name' => 'Novo', 'email' => 'novo@empresa.com', 'first_access' => true, 'password_hint' => 'Pelo menos 8 caracteres.']);

        $this->postJson("/api/v1/auth/access/{$token}", [])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson("/api/v1/auth/access/{$token}", ['password' => 'abc', 'password_confirmation' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson("/api/v1/auth/access/{$token}", ['password' => $this->pw, 'password_confirmation' => Str::password(16)])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->postJson("/api/v1/auth/access/{$token}", ['password' => $this->pw, 'password_confirmation' => $this->pw])
            ->assertOk()->assertJsonPath('data.user.email', 'novo@empresa.com');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()?->hasPassword());
    }

    public function test_the_link_works_once_and_without_changing_the_password_when_one_exists(): void
    {
        $user = User::factory()->create(['email' => 'ana@empresa.com', 'password' => $this->pw]);
        $this->postJson('/api/v1/auth/access-link', ['email' => 'ana@empresa.com']);
        $token = $this->tokenSentTo('ana@empresa.com');

        $this->postJson("/api/v1/auth/access/{$token}", [])->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->postJson('/api/v1/auth/logout');

        $this->postJson("/api/v1/auth/access/{$token}", [])->assertUnprocessable()->assertJsonPath('errors.token.0', 'Link inválido ou vencido. Peça um novo na tela de entrar.');
        $this->getJson("/api/v1/auth/access/{$token}")->assertUnprocessable();
    }

    public function test_an_expired_link_or_a_deactivated_person_cannot_enter(): void
    {
        $user = User::factory()->create(['email' => 'ana@empresa.com']);
        $this->postJson('/api/v1/auth/access-link', ['email' => 'ana@empresa.com']);
        $token = $this->tokenSentTo('ana@empresa.com');

        $this->travel(16)->minutes();
        $this->postJson("/api/v1/auth/access/{$token}", [])->assertUnprocessable();
        $this->travelBack();

        Mail::fake();
        $this->postJson('/api/v1/auth/access-link', ['email' => 'ana@empresa.com']);
        $fresh = $this->tokenSentTo('ana@empresa.com');
        $user->update(['active' => false]);
        $this->postJson("/api/v1/auth/access/{$fresh}", [])->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_only_the_hash_of_the_token_is_stored(): void
    {
        User::factory()->create(['email' => 'ana@empresa.com']);
        $this->postJson('/api/v1/auth/access-link', ['email' => 'ana@empresa.com']);
        $token = $this->tokenSentTo('ana@empresa.com');

        $this->assertDatabaseMissing('login_links', ['token_hash' => $token]);
        $this->assertDatabaseHas('login_links', ['token_hash' => hash('sha256', $token), 'purpose' => 'access', 'user_type' => 'user']);
    }

    public function test_make_admin_create_creates_the_person_without_password_and_sends_a_24h_link(): void
    {
        $this->artisan('users:create-admin', ['email' => 'Maria.Silva@Empresa.com'])->assertSuccessful()->expectsOutputToContain('/acesso/');

        $user = User::query()->where('email', 'maria.silva@empresa.com')->firstOrFail();
        $this->assertSame('Maria Silva', $user->name);
        $this->assertFalse($user->hasPassword());
        Mail::assertQueued(AccessLinkMail::class, fn (AccessLinkMail $mail) => $mail->firstAccess && $mail->minutes === 1440);

        $this->artisan('users:create-admin', ['email' => 'nao-e-email'])->assertFailed();
    }
}
