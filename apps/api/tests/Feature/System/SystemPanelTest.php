<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditEvent;
use Illuminate\Foundation\Console\QueuedCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Bloco 10: o painel do sistema (ADR-024). Saúde, informações e backups; só o super administrador. */
final class SystemPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->super = User::factory()->create();
        $this->super->forceFill(['is_superadmin' => true])->save();
        Storage::fake('backups');
        config(['backup.backup.name' => 'demo-test', 'backup.monitor_backups.0.name' => 'demo-test']);
    }

    public function test_only_the_superadmin_opens_the_panel_not_even_the_administrator(): void
    {
        $admin = User::factory()->administrator()->create();

        foreach (['/api/v1/system/status', '/api/v1/system/backups'] as $url) {
            $this->actingAs($admin)->getJson($url)->assertForbidden();
        }
        $this->actingAs($admin)->postJson('/api/v1/system/backups')->assertForbidden();
    }

    public function test_health_says_what_is_running_and_what_stopped(): void
    {
        Cache::put('heartbeat:worker', time() - 20, 600);
        Cache::forget('heartbeat:scheduler');

        $checks = collect($this->actingAs($this->super)->getJson('/api/v1/system/status')->assertOk()->json('data.checks'))->keyBy('key');

        $this->assertSame(['database', 'redis', 'queue', 'failed_jobs', 'scheduler', 'disk', 'backup'], $checks->keys()->all());
        $this->assertSame('success', $checks['database']['status']);
        $this->assertSame('success', $checks['redis']['status']);
        $this->assertSame('danger', $checks['scheduler']['status']);
        $this->assertSame('danger', $checks['backup']['status'], 'Sem nenhum backup ainda.');
    }

    public function test_backups_are_listed_newest_first_and_only_a_listed_one_downloads(): void
    {
        Storage::disk('backups')->put('demo-test/2026-11-25-02-10-00.zip', 'zip antigo');
        Storage::disk('backups')->put('demo-test/2026-11-26-02-10-00.zip', 'zip novo');

        $list = $this->actingAs($this->super)->getJson('/api/v1/system/backups')->assertOk();
        $this->assertSame(['2026-11-26-02-10-00.zip', '2026-11-25-02-10-00.zip'], collect($list->json('data.backups'))->pluck('name')->all());

        $download = $this->actingAs($this->super)->get($list->json('data.backups.0.download'))->assertOk();
        $this->assertSame('zip novo', $download->streamedContent());
        $this->assertSame('2026-11-26-02-10-00.zip', AuditEvent::query()->where('action', 'system.backup_downloaded')->firstOrFail()->metadata['file']);

        $this->actingAs($this->super)->get('/api/v1/system/backups/download?disco=backups&arquivo=../../.env')->assertNotFound();
    }

    public function test_backup_now_goes_to_the_queue_and_to_the_audit(): void
    {
        Queue::fake();

        $this->actingAs($this->super)->postJson('/api/v1/system/backups')->assertStatus(202);

        Queue::assertPushed(QueuedCommand::class);
        $this->assertTrue(AuditEvent::query()->where('action', 'system.backup_requested')->where('actor_id', $this->super->id)->exists());
    }
}
