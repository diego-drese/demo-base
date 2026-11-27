<?php

declare(strict_types=1);

namespace Tests\Feature\Terms;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Models\DeviceSession;
use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Models\Delivery;
use App\Domain\Notifications\Models\Notification;
use App\Domain\Notifications\Models\PushSubscription;
use App\Domain\Notifications\Ports\PushSender;
use App\Domain\Shared\Audit\AuditEvent;
use App\Domain\Terms\Acceptors;
use App\Domain\Terms\Actions\AcceptVersion;
use App\Domain\Terms\Jobs\AnnounceVersionBatchJob;
use App\Domain\Terms\Jobs\AnnounceVersionJob;
use App\Domain\Terms\Models\TermAcceptance;
use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Models\TermVersion;
use Database\Seeders\TermsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

/** Bloco 16: a central de termos e políticas (ADR-030). */
final class TermsTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Cache::flush();
        // Push ligado na instalação (a CI não tem chaves VAPID): os canais oferecidos são e-mail e push.
        $this->app->instance(PushSender::class, new class implements PushSender
        {
            public function enabled(): bool
            {
                return true;
            }

            public function publicKey(): ?string
            {
                return 'chave-publica';
            }

            public function send(PushSubscription $subscription, array $payload): string
            {
                return 'sent';
            }
        });
        $this->super = User::factory()->create(['name' => 'Técnico']);
        $this->super->forceFill(['is_superadmin' => true])->save();
    }

    /** Cria um documento pela tela, escreve o rascunho e publica. */
    private function publish(string $name, string $audience = 'todos', bool $mandatory = true, array $channels = ['email', 'push'], ?string $summary = null): TermDocument
    {
        // Pelo painel, sem a sessão do app (o super administrador não passa pelo MFA aqui).
        $this->app['auth']->forgetGuards();
        $this->withoutHeader('Origin');
        $document = TermDocument::query()->where('name', $name)->first();
        if ($document === null) {
            $this->actingAs($this->super)->postJson('/api/v1/resources/termos/actions/novo', ['name' => $name, 'audience' => $audience, 'mandatory' => $mandatory])->assertOk();
            $document = TermDocument::query()->where('name', $name)->firstOrFail();
        }
        $this->actingAs($this->super)->postJson('/api/v1/resources/termos/actions/rascunho', ['ids' => [$document->id], 'body' => "Texto de {$name} **importante** ".Str::random(6)."\n\n<script>alert(1)</script>", 'summary' => $summary])->assertOk();
        $this->actingAs($this->super)->postJson('/api/v1/resources/termos/actions/publicar', ['ids' => [$document->id], 'channels' => $channels])->assertOk();

        return $document->fresh();
    }

    private function accept(User|PortalUser $who, TermDocument $document): void
    {
        app(AcceptVersion::class)(TermVersion::query()->findOrFail($document->current_version_id), $who instanceof User ? 'equipe' : 'portal', [
            'type' => $who->accountType(), 'id' => $who->id, 'name' => $who->name, 'email' => $who->email,
        ], ['ip' => '10.0.0.1', 'user_agent' => 'Teste', 'device' => 'Teste']);
    }

    /** Uma sessão de verdade (como depois do login), para o bloqueio da API valer. */
    private function loggedIn(User|PortalUser $who): void
    {
        // Esquece quem agiu antes (o super administrador que publicou): o guard do Sanctum guarda a pessoa.
        $this->app['auth']->forgetGuards();
        $this->withHeader('Origin', 'http://'.explode(',', (string) config('sanctum.stateful')[0] ?? 'localhost')[0]);
        $device = DeviceSession::query()->create([
            'user_type' => $who->accountType(), 'user_id' => $who->id, 'device_id' => (string) Str::uuid(), 'device_label' => 'Chrome no macOS',
            'ip' => '127.0.0.1', 'expires_at' => now()->addDays(30),
        ]);
        $this->actingAs($who, $who instanceof User ? null : $who->guardName())->withSession([Auth::guard($who->guardName())->getName() => $who->id, DeviceSessions::SESSION_KEY => $device->id]);
    }

    public function test_the_seed_creates_drafts_for_each_front_and_blocks_nobody(): void
    {
        $this->seed(TermsSeeder::class);
        $this->assertSame(
            ['politica-de-privacidade' => 'todos', 'termos-de-uso-equipe' => 'equipe', 'termos-de-uso-portal' => 'portal'],
            TermDocument::query()->orderBy('slug')->pluck('audience', 'slug')->all(),
        );
        $this->assertSame(3, TermVersion::query()->whereNull('number')->count());
        $team = TermDocument::query()->where('slug', 'termos-de-uso-equipe')->firstOrFail()->draft->body;
        $this->assertStringContainsString('(equipe)', $team, 'A equipe recebe o modelo dela (termos-de-uso-user.md).');
        $this->assertStringNotContainsString('{produto}', $team);
        $this->assertStringContainsString((string) config('app.name'), $team);
        // Na auditoria e nas telas, o front aparece pelo nome ("Todos"), nunca pela chave.
        $privacy = TermDocument::query()->where('slug', 'politica-de-privacidade')->firstOrFail();
        $this->assertSame('Todos', AuditEvent::query()->where('resource_type', 'term_document')->where('resource_id', $privacy->id)->sole()->changes['after']['audience']);
        $this->actingAs($this->super)->getJson('/api/v1/resources/termos/'.$privacy->id)->assertOk()->assertJsonPath('data.subtitle', 'Todos · aceite obrigatório');

        // Um front novo (ex.: um app do Windows): rodar de novo só cria o que falta.
        config(['terms.fronts.cliente-windows' => ['label' => 'Cliente Windows', 'account' => 'portal_user']]);
        $this->seed(TermsSeeder::class);
        $this->assertSame(4, TermDocument::query()->count());
        $this->assertSame('Termos de uso (Cliente Windows)', TermDocument::query()->where('slug', 'termos-de-uso-cliente-windows')->value('name'));

        $ana = User::factory()->create();
        $this->loggedIn($ana);
        $this->getJson('/api/v1/me/sessions')->assertOk();
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.terms_pending', 0);
    }

    public function test_only_the_superadmin_manages_the_terms(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->getJson('/api/v1/resources/termos')->assertForbidden();
        $this->actingAs($admin)->getJson('/api/v1/resources/termos-aceites')->assertForbidden();
        $this->actingAs($this->super)->getJson('/api/v1/resources/termos')->assertOk();
    }

    public function test_publishing_freezes_the_version_and_the_public_page_shows_every_version(): void
    {
        $document = $this->publish('Contrato do portal', 'portal', summary: 'Primeira versão.');
        $first = $document->currentVersion;
        $this->assertSame(1, $first->number);
        $this->assertStringStartsWith('Texto de Contrato do portal **importante**', $first->body, 'A versão guarda o Markdown.');
        $this->assertSame('contrato-do-portal', $document->slug);

        $this->assertThrows(fn () => $first->forceFill(['body' => '<p>outro</p>'])->save(), LogicException::class, 'Uma versão publicada não muda');
        $this->assertThrows(fn () => $first->delete(), LogicException::class);

        $this->publish('Contrato do portal', 'portal', summary: 'Mudou a cláusula 2.');
        $this->assertSame(2, $document->fresh()->currentVersion->number);

        // Público, sem login: só no front a que vale (o contrato é do portal).
        $this->getJson('/api/v1/portal/terms')->assertOk()->assertJsonPath('data.0.slug', 'contrato-do-portal');
        $this->getJson('/api/v1/terms/contrato-do-portal')->assertNotFound();
        $this->getJson('/api/v1/portal/terms/contrato-do-portal')->assertOk()
            ->assertJsonPath('data.version.number', 2)->assertJsonPath('data.current', true)->assertJsonCount(2, 'data.versions');
        $html = $this->getJson('/api/v1/portal/terms/contrato-do-portal')->json('data.version.body');
        $this->assertStringContainsString('<strong>importante</strong>', $html, 'O Markdown vira HTML com formatação mínima.');
        $this->assertStringNotContainsString('<script>', $html, 'HTML digitado no Markdown vira texto.');
        $this->getJson('/api/v1/portal/terms/contrato-do-portal/1')->assertOk()
            ->assertJsonPath('data.version.summary', 'Primeira versão.')->assertJsonPath('data.current', false);

        // O endereço não muda depois de publicado.
        $this->actingAs($this->super)->postJson('/api/v1/resources/termos/actions/editar', ['ids' => [$document->id], 'name' => 'Contrato', 'slug' => 'outro', 'audience' => 'portal', 'mandatory' => true])
            ->assertUnprocessable();
        // Publicado não se exclui (os aceites são prova): o botão nem existe.
        $this->actingAs($this->super)->postJson('/api/v1/resources/termos/actions/excluir', ['ids' => [$document->id]])->assertUnprocessable();
        $this->assertNotNull($document->fresh());
    }

    public function test_a_mandatory_term_blocks_the_api_until_accepted_and_keeps_the_proof(): void
    {
        $document = $this->publish('Termos da equipe', 'equipe');
        $ana = User::factory()->create(['name' => 'Ana', 'email' => 'ana@empresa.com']);
        $this->loggedIn($ana);

        $this->getJson('/api/v1/me/sessions')->assertForbidden()->assertJsonPath('code', 'terms_pending');
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.terms_pending', 1);
        $pending = $this->getJson('/api/v1/me/terms')->assertOk()->assertJsonCount(1, 'data');
        $this->assertStringContainsString('Texto de Termos da equipe', $pending->json('data.0.body'));

        $this->postJson('/api/v1/me/terms/'.$pending->json('data.0.version_id').'/accept', [], ['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/130.0'])->assertOk();
        $this->getJson('/api/v1/me/sessions')->assertOk();
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.terms_pending', 0);

        $proof = TermAcceptance::query()->sole();
        $this->assertSame(['Ana', 'ana@empresa.com', 'user'], [$proof->account_name, $proof->account_email, $proof->account_type]);
        $this->assertNotNull($proof->ip);
        $this->assertNotNull($proof->device);
        $this->assertThrows(fn () => $proof->delete(), LogicException::class);
    }

    public function test_a_new_version_asks_again_and_each_front_only_sees_its_own_terms(): void
    {
        $document = $this->publish('Termos da equipe', 'equipe');
        $ana = User::factory()->create();
        $this->accept($ana, $document);
        $carla = PortalUser::factory()->create();

        // O termo é da equipe: o cliente do portal não é barrado.
        $this->loggedIn($carla);
        $this->getJson('/api/v1/portal/me/sessions')->assertOk();

        $this->loggedIn($ana);
        $this->getJson('/api/v1/me/sessions')->assertOk();
        $this->publish('Termos da equipe', 'equipe');
        $this->loggedIn($ana);
        $this->getJson('/api/v1/me/sessions')->assertForbidden()->assertJsonPath('code', 'terms_pending');
    }

    public function test_an_informative_document_blocks_nobody(): void
    {
        $this->publish('Sobre os cookies', 'todos', mandatory: false);
        $ana = User::factory()->create();
        $this->loggedIn($ana);
        $this->getJson('/api/v1/me/sessions')->assertOk();
    }

    public function test_publishing_shows_the_impacted_and_warns_them_through_the_queue_on_the_chosen_channels(): void
    {
        $document = $this->publish('Política', 'todos');
        $ana = User::factory()->create();
        $bia = User::factory()->create();
        $carla = PortalUser::factory()->create();
        $gone = User::factory()->create(['active' => false]);
        foreach ([$ana, $bia, $carla, $gone] as $who) {
            $this->accept($who, $document);
        }

        $this->actingAs($this->super)->postJson('/api/v1/resources/termos/actions/rascunho', ['ids' => [$document->id], 'body' => 'Nova política', 'summary' => 'Agora guardamos o IP.'])->assertOk();
        $detail = $this->actingAs($this->super)->getJson('/api/v1/resources/termos/'.$document->id)->assertOk();
        $publish = collect($detail->json('data.actions'))->firstWhere('key', 'publicar');
        $labels = array_column($publish['fields'], 'label');
        $this->assertContains('4 pessoas aceitaram uma versão anterior e serão avisadas no sino. Pessoas desativadas ficam de fora.', $labels);
        $channels = collect($publish['fields'])->firstWhere('key', 'channels');
        $this->assertSame(['email', 'push'], $channels['default'] ?? $channels['value'] ?? null);

        // Só e-mail (sem push): o sino sempre vai.
        $this->actingAs($this->super)->postJson('/api/v1/resources/termos/actions/publicar', ['ids' => [$document->id], 'channels' => ['email']])
            ->assertOk()->assertJsonPath('data.message', 'Versão 2 publicada. O aviso para 4 pessoas saiu para a fila.');

        $notified = Notification::query()->where('type', 'terms.updated')->get();
        $this->assertEqualsCanonicalizing([['user', $ana->id], ['user', $bia->id], ['portal_user', $carla->id]], $notified->map(fn ($n) => [$n->recipient_type, $n->recipient_id])->all());
        $this->assertSame('Agora guardamos o IP.', $notified->first()->body);
        $this->assertSame([Channel::Email], Delivery::query()->pluck('channel')->unique()->values()->all());
        $this->assertSame(3, $document->fresh()->currentVersion->notified_count);
    }

    public function test_the_warning_goes_in_batches(): void
    {
        $document = $this->publish('Política', 'equipe');
        foreach (User::factory()->count(3)->create() as $who) {
            $this->accept($who, $document);
        }
        Queue::fake();
        $this->publish('Política', 'equipe');

        Queue::assertPushed(AnnounceVersionBatchJob::class, 0);
        // O job que separa os lotes roda pela fila; aqui, na mão.
        Queue::assertPushed(AnnounceVersionJob::class, function ($job): bool {
            $job->handle(app(Acceptors::class));

            return true;
        });
        Queue::assertPushed(AnnounceVersionBatchJob::class, fn (AnnounceVersionBatchJob $batch) => $batch->accountType === 'user' && count($batch->accountIds) === 3);
    }

    public function test_two_apps_with_the_same_account_each_see_their_own_terms_by_the_x_front_header(): void
    {
        // O exemplo do config/terms.php: o cliente entra por um app web e por um app do Windows.
        config(['terms.fronts' => [
            'equipe' => ['label' => 'Equipe', 'account' => 'user'],
            'cliente-web' => ['label' => 'Cliente web', 'account' => 'portal_user'],
            'cliente-windows' => ['label' => 'Cliente Windows', 'account' => 'portal_user'],
        ]]);
        $this->publish('Licença do app Windows', 'cliente-windows');
        $carla = PortalUser::factory()->create();
        $this->loggedIn($carla);

        $this->getJson('/api/v1/portal/me/sessions', ['X-Front' => 'cliente-web'])->assertOk();
        $this->getJson('/api/v1/portal/me/sessions', ['X-Front' => 'cliente-windows'])->assertForbidden()->assertJsonPath('code', 'terms_pending');
        $pending = $this->getJson('/api/v1/portal/me/terms', ['X-Front' => 'cliente-windows'])->assertJsonCount(1, 'data');
        $this->postJson('/api/v1/portal/me/terms/'.$pending->json('data.0.version_id').'/accept', [], ['X-Front' => 'cliente-windows'])->assertOk();
        $this->getJson('/api/v1/portal/me/sessions', ['X-Front' => 'cliente-windows'])->assertOk();
        $this->assertSame('cliente-windows', TermAcceptance::query()->sole()->front);

        // A página pública também segue o front; e a equipe não pode se passar por um app do cliente.
        $this->withoutHeader('Origin');
        $this->getJson('/api/v1/portal/terms', ['X-Front' => 'cliente-windows'])->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/portal/terms', ['X-Front' => 'cliente-web'])->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/terms', ['X-Front' => 'cliente-windows'])->assertJsonCount(0, 'data');
    }
}
