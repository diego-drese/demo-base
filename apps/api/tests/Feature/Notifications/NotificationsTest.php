<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Domain\Identity\Models\DeviceSession;
use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use App\Domain\Notifications\Actions\DispatchDeliveries;
use App\Domain\Notifications\Enums\DeliveryStatus;
use App\Domain\Notifications\Mail\NotificationMail;
use App\Domain\Notifications\Models\Delivery;
use App\Domain\Notifications\Models\Notification;
use App\Domain\Notifications\Models\PushSubscription;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Notifications\Ports\PushSender;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Spatie\Backup\Events\BackupHasFailed;
use Tests\TestCase;

/** Bloco 15: a central de notificações e o push (ADR-029). */
final class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{endpoint: string, payload: array<string, mixed>}> */
    private array $pushed = [];

    private string $pushResult = 'sent';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Cache::flush();
        $test = $this;
        $this->app->instance(PushSender::class, new class($test) implements PushSender
        {
            public function __construct(private readonly NotificationsTest $test) {}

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
                return $this->test->recordPush($subscription->endpoint, $payload);
            }
        });
    }

    /** @param array<string, mixed> $payload */
    public function recordPush(string $endpoint, array $payload): string
    {
        $this->pushed[] = ['endpoint' => $endpoint, 'payload' => $payload];

        return $this->pushResult;
    }

    private function subscribe(User|PortalUser $who, string $endpoint = 'https://push.example.com/abc'): void
    {
        PushSubscription::query()->create(['recipient_type' => $who->accountType(), 'recipient_id' => $who->id, 'endpoint' => $endpoint, 'public_key' => 'k', 'auth_token' => 'a']);
    }

    public function test_a_critical_notification_reaches_the_bell_email_and_push_at_once(): void
    {
        $ana = User::factory()->create(['email' => 'ana@empresa.com']);
        $this->subscribe($ana);

        app(Notifier::class)->notify('security.new_device', [$ana], 'Um aparelho novo entrou', 'Chrome no macOS', '/nao-fui-eu/x', ['action_label' => 'Não fui eu']);

        $this->actingAs($ana)->getJson('/api/v1/me/notifications/unread')->assertJsonPath('data.unread', 1);
        Mail::assertSent(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo('ana@empresa.com') && $mail->actionLabel === 'Não fui eu' && str_ends_with((string) $mail->url, '/nao-fui-eu/x'));
        $this->assertSame('Um aparelho novo entrou', $this->pushed[0]['payload']['title']);
        $this->assertSame(0, Delivery::query()->where('status', DeliveryStatus::Pending)->count());
    }

    public function test_outside_business_hours_email_and_push_wait_but_the_bell_shows_now(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-28 22:00', 'America/Sao_Paulo')); // sábado à noite
        $super = User::factory()->create();
        $super->forceFill(['is_superadmin' => true])->save();

        app(Notifier::class)->notify('platform.job_failed', [$super], 'Uma tarefa falhou', 'detalhe');

        $this->assertSame(1, Notification::query()->count());
        $delivery = Delivery::query()->where('channel', 'email')->sole();
        $this->assertSame(DeliveryStatus::Pending, $delivery->status);
        $this->assertSame('2026-11-30 08:00', $delivery->next_attempt_at->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i'));
        Mail::assertNothingSent();

        $this->travelTo(CarbonImmutable::parse('2026-11-30 08:01', 'America/Sao_Paulo'));
        $this->artisan('notifications:send')->assertSuccessful();
        Mail::assertSent(NotificationMail::class);
    }

    public function test_the_person_turns_channels_off_and_the_bell_still_receives(): void
    {
        $ana = User::factory()->create();
        $this->subscribe($ana);

        $types = collect($this->actingAs($ana)->getJson('/api/v1/me/notifications/preferences')->assertOk()->json('data.types'))->pluck('type');
        $this->assertContains('security.new_device', $types->all());
        $this->assertNotContains('platform.backup_failed', $types->all(), 'Só o super administrador recebe os da plataforma.');

        $this->actingAs($ana)->putJson('/api/v1/me/notifications/preferences', ['types' => [['type' => 'security.new_device', 'email' => false, 'push' => false]]])->assertOk();
        app(Notifier::class)->notify('security.new_device', [$ana], 'Aparelho novo');

        Mail::assertNothingSent();
        $this->assertSame([], $this->pushed);
        $this->assertSame(['skipped', 'skipped'], Delivery::query()->orderBy('channel')->pluck('status')->map->value->all());
        $this->actingAs($ana)->getJson('/api/v1/me/notifications/unread')->assertJsonPath('data.unread', 1);
    }

    public function test_the_list_marks_as_read_and_each_one_sees_only_their_own(): void
    {
        $ana = User::factory()->create();
        $client = PortalUser::factory()->create();
        app(Notifier::class)->notify('general.test', [$ana], 'Para a Ana');
        app(Notifier::class)->notify('general.test', [$ana], 'Outra para a Ana');
        app(Notifier::class)->notify('general.test', [$client], 'Para o cliente');

        $list = $this->actingAs($ana)->getJson('/api/v1/me/notifications')->assertOk();
        $this->assertSame(['Outra para a Ana', 'Para a Ana'], collect($list->json('data'))->pluck('title')->all());
        $id = $list->json('data.0.id');

        $this->actingAs($ana)->postJson("/api/v1/me/notifications/{$id}/read")->assertJsonPath('data.unread', 1);
        $this->assertCount(2, $this->actingAs($ana)->getJson('/api/v1/me/notifications?filtro=todas')->json('data'));
        $this->actingAs($ana)->postJson('/api/v1/me/notifications/read-all')->assertJsonPath('data.unread', 0);

        $other = Notification::query()->where('recipient_type', 'portal_user')->sole();
        $this->actingAs($ana)->postJson("/api/v1/me/notifications/{$other->id}/read")->assertOk();
        $this->assertNull($other->fresh()->read_at, 'A equipe não mexe na notificação do cliente.');
        $this->actingAs($client, 'portal')->getJson('/api/v1/portal/me/notifications')->assertOk()->assertJsonPath('data.0.title', 'Para o cliente');
    }

    public function test_push_subscription_test_button_and_a_device_that_gave_up(): void
    {
        $ana = User::factory()->create();
        $this->actingAs($ana)->postJson('/api/v1/me/notifications/push', ['endpoint' => 'https://push.example.com/um', 'keys' => ['p256dh' => 'p', 'auth' => 'a']])->assertNoContent();
        $this->actingAs($ana)->getJson('/api/v1/me/notifications/preferences')->assertJsonPath('data.push', ['available' => true, 'public_key' => 'chave-publica', 'devices' => 1]);

        $this->pushResult = 'expired';
        $this->actingAs($ana)->postJson('/api/v1/me/notifications/test')->assertStatus(202);

        $this->assertSame('https://push.example.com/um', $this->pushed[0]['endpoint']);
        $this->assertSame(0, PushSubscription::query()->count(), 'O aparelho que desistiu sai da lista.');
    }

    public function test_a_failing_channel_is_retried_then_given_up(): void
    {
        $ana = User::factory()->create();
        $this->subscribe($ana);
        $this->pushResult = 'Serviço fora do ar';

        app(Notifier::class)->notify('general.test', [$ana], 'Teste');
        $delivery = Delivery::query()->where('channel', 'push')->sole();
        $this->assertSame([DeliveryStatus::Pending, 1], [$delivery->status, $delivery->attempts]);

        foreach ([1, 2] as $_) {
            $this->travel(16)->minutes();
            app(DispatchDeliveries::class)();
        }
        $this->assertSame([DeliveryStatus::Failed, 3, 'Serviço fora do ar'], [$delivery->fresh()->status, $delivery->fresh()->attempts, $delivery->fresh()->last_error]);
    }

    public function test_platform_alerts_go_to_superadmins_once(): void
    {
        $super = User::factory()->create();
        $super->forceFill(['is_superadmin' => true])->save();
        User::factory()->administrator()->create();

        event(new BackupHasFailed(new \RuntimeException('Disco cheio'), 'backups', 'demo'));
        event(new BackupHasFailed(new \RuntimeException('Disco cheio'), 'backups', 'demo'));

        $this->assertSame(1, Notification::query()->count());
        $this->assertSame([$super->id, 'platform.backup_failed', 'Disco cheio'], Notification::query()->get(['recipient_id', 'type', 'body'])->map(fn ($n) => [$n->recipient_id, $n->type, $n->body])->first());

        Cache::forget('heartbeat:worker');
        $this->artisan('notifications:platform-check')->assertSuccessful();
        $this->assertTrue(Notification::query()->where('type', 'platform.queue_stopped')->exists());
    }

    public function test_the_administrator_closing_sessions_notifies_the_person(): void
    {
        $admin = User::factory()->administrator()->create();
        $bia = User::factory()->create();
        DeviceSession::query()->create(['user_type' => 'user', 'user_id' => $bia->id, 'device_id' => 'x', 'device_label' => 'Chrome', 'ip' => '1.1.1.1', 'expires_at' => now()->addDay()]);

        $this->actingAs($admin)->postJson('/api/v1/resources/usuarios/actions/encerrar-sessoes', ['ids' => [$bia->id]])->assertOk();

        $this->assertTrue(Notification::query()->where('recipient_id', $bia->id)->where('type', 'security.sessions_revoked')->exists());
    }

    public function test_old_read_notifications_are_pruned(): void
    {
        $ana = User::factory()->create();
        app(Notifier::class)->notify('general.test', [$ana], 'Velha');
        app(Notifier::class)->notify('general.test', [$ana], 'Não lida');
        Notification::query()->where('title', 'Velha')->update(['read_at' => now()->subDays(100)]);

        $this->artisan('model:prune', ['--model' => [Notification::class]])->assertSuccessful();

        $this->assertSame(['Não lida'], Notification::query()->pluck('title')->all());
    }
}
