<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditEvent;
use App\Http\Panel\Field;
use App\Support\Time\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Bloco 19 (ADR-033): o banco e o Laravel sempre em UTC; o fuso de quem usa só entra para ler, mostrar e filtrar. */
final class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->super = User::factory()->create();
        $this->super->forceFill(['is_superadmin' => true])->save();
    }

    public function test_the_application_and_the_database_connection_are_always_utc(): void
    {
        $this->assertSame('UTC', config('app.timezone'), 'O Laravel é sempre UTC (config/app.php); o fuso das telas é o display_timezone.');
        $this->assertSame('UTC', date_default_timezone_get());
        $this->assertSame('+00:00', DB::selectOne('select @@session.time_zone as tz')->tz, 'A conexão do MySQL é sempre UTC (config/database.php).');

        // O que o MySQL preenche sozinho (CURRENT_TIMESTAMP) e o que o Laravel grava batem.
        $mysqlNow = CarbonImmutable::parse(DB::selectOne('select now() as n')->n, 'UTC');
        $this->assertLessThan(60, abs($mysqlNow->diffInSeconds(now())));
    }

    public function test_what_the_person_types_is_local_time_and_is_saved_in_utc(): void
    {
        config(['app.display_timezone' => 'America/Sao_Paulo']);
        $this->assertSame('2026-11-24 17:30:00', Field::moment('2026-11-24T14:30')->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', Field::moment('2026-11-24T14:30')->timezoneName);

        // Outro país: só o fuso de exibição muda; o banco continua em UTC.
        config(['app.display_timezone' => 'America/Mexico_City']);
        $this->assertSame('2026-11-24 20:30:00', Field::moment('2026-11-24T14:30')->format('Y-m-d H:i:s'));
    }

    public function test_the_api_sends_utc_and_the_screen_shows_it_in_the_display_timezone(): void
    {
        config(['app.display_timezone' => 'America/Mexico_City']);
        $this->actingAs($this->super)->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('data.locale.timezone', 'America/Mexico_City')
            ->assertJsonPath('data.locale.language', 'pt-BR');

        $this->super->forceFill(['last_login_at' => CarbonImmutable::parse('2026-11-25 01:30:00', 'UTC')])->save();
        $row = collect($this->actingAs($this->super)->getJson('/api/v1/resources/usuarios')->json('data'))->firstWhere('id', $this->super->id);
        $this->assertSame('2026-11-25T01:30:00+00:00', $row['last_login_at'], 'A API manda o instante em UTC; o app converte.');

        // O que o servidor mesmo formata (tela, CSV, e-mail) sai no fuso de exibição.
        Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => []]);
        $event = AuditEvent::query()->where('action', 'role.created')->sole();
        DB::table('audit_events')->where('id', $event->id)->update(['occurred_at' => '2026-11-25 01:30:00']);
        $subtitle = $this->actingAs($this->super)->getJson('/api/v1/resources/auditoria/'.$event->id)->assertOk()->json('data.subtitle');
        $this->assertStringEndsWith('24/11/2026 19:30:00', $subtitle);
    }

    public function test_a_day_filter_is_the_local_day(): void
    {
        config(['app.display_timezone' => 'America/Sao_Paulo']);
        // 25/11 01:30 em UTC = 24/11 22:30 em Brasília: entra no filtro do dia 24, não no do dia 25.
        $this->super->forceFill(['last_login_at' => CarbonImmutable::parse('2026-11-25 01:30:00', 'UTC')])->save();
        $ids = fn (string $day) => collect($this->actingAs($this->super)->getJson("/api/v1/resources/usuarios?acesso_de={$day}&acesso_ate={$day}")->assertOk()->json('data'))->pluck('id')->all();

        $this->assertContains($this->super->id, $ids('2026-11-24'));
        $this->assertNotContains($this->super->id, $ids('2026-11-25'));
        $this->assertSame('2026-11-24 03:00:00', app(LocalTime::class)->dayStart('2026-11-24')->format('Y-m-d H:i:s'));
    }

    public function test_scheduled_times_are_local(): void
    {
        $backup = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'backup:run'));
        $this->assertNotNull($backup);
        $this->assertSame('10 2 * * *', $backup->expression);
        $this->assertSame(config('app.display_timezone'), $backup->timezone, '"Às 2h" é 2h no fuso da instalação, não em UTC.');
    }
}
