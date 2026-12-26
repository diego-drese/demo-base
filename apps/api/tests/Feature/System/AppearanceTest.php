<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Domain\Identity\Mail\AccessLinkMail;
use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditEvent;
use App\Domain\System\Appearance\Contrast;
use App\Domain\System\Appearance\ThemeTokens;
use App\Domain\System\Ports\Branding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Bloco 14: a aparência (ADR-028). Nome, 11 temas (claro + escuro), contraste, logo, ícone e o tema de cada pessoa. */
final class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->super = User::factory()->create();
        $this->super->forceFill(['is_superadmin' => true])->save();
    }

    public function test_the_ready_themes_are_readable_in_light_and_dark(): void
    {
        $presets = ThemeTokens::presets();

        $this->assertCount(11, $presets);
        $this->assertSame('ouro', ThemeTokens::DEFAULT_PRESET);
        $this->assertArrayHasKey(ThemeTokens::DEFAULT_PRESET, $presets);
        foreach ($presets as $key => $preset) {
            $this->assertSame([], Contrast::failures($preset['tokens']), "{$key} claro");
            $this->assertSame([], Contrast::failures($preset['dark_tokens']), "{$key} escuro");
        }
    }

    public function test_the_public_brand_works_without_login_and_brings_light_and_dark(): void
    {
        $brand = $this->getJson('/api/v1/brand')->assertOk()->json('data');
        $this->assertSame(config('app.name'), $brand['product_name']);
        $this->assertNull($brand['logo']);

        $css = $this->get($brand['tokens'])->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8')->getContent();
        $this->assertStringContainsString('--action-primary: '.ThemeTokens::defaults()['action_primary'].';', (string) $css);
        $this->assertStringContainsString(':root[data-theme="dark"]', (string) $css);
        $this->assertStringContainsString('prefers-color-scheme: dark', (string) $css);
    }

    public function test_only_the_superadmin_changes_the_appearance(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->getJson('/api/v1/system/appearance')->assertForbidden();
        $this->actingAs($admin)->putJson('/api/v1/system/appearance', [])->assertForbidden();
        $this->actingAs($this->super)->getJson('/api/v1/system/appearance')->assertOk()->assertJsonCount(11, 'data.presets');
    }

    public function test_saving_a_theme_changes_the_name_the_colors_and_the_emails_at_once(): void
    {
        $verde = ThemeTokens::presets()['verde'];

        $this->actingAs($this->super)->putJson('/api/v1/system/appearance', ['product_name' => 'Loja do João', 'preset' => 'verde', 'colors' => $verde['tokens'], 'dark_colors' => $verde['dark_tokens']])
            ->assertOk()->assertJsonPath('data.preset', 'verde');

        $this->assertSame('Loja do João', $this->getJson('/api/v1/brand')->json('data.product_name'));
        $this->assertStringContainsString('--action-primary: '.$verde['tokens']['action_primary'].';', (string) $this->get('/api/v1/brand/tokens.css')->getContent());
        $this->actingAs($this->super)->getJson('/api/v1/auth/me')->assertJsonPath('data.product.name', 'Loja do João');

        $html = (new AccessLinkMail('Ana', 'http://x/acesso/abc', app(Branding::class)->name(), true, 15))->render();
        $this->assertStringContainsString('Loja do João', $html);
        $this->assertStringContainsString('background:'.$verde['tokens']['action_primary'], $html);
        $this->assertTrue(AuditEvent::query()->where('action', 'system.appearance_saved')->exists());
    }

    public function test_a_theme_that_would_be_hard_to_read_is_refused(): void
    {
        $colors = ThemeTokens::defaults();
        $colors['action_primary'] = '#F4F6F9';

        $this->actingAs($this->super)->putJson('/api/v1/system/appearance', ['product_name' => 'X', 'colors' => $colors, 'dark_colors' => ThemeTokens::darkDefaults()])
            ->assertUnprocessable()->assertJsonPath('errors.colors.0', fn (string $message) => str_starts_with($message, 'Tema claro: contraste baixo em "Texto do botão principal"'));
        $this->actingAs($this->super)->putJson('/api/v1/system/appearance', ['product_name' => 'X', 'colors' => ['brand_primary' => 'red'], 'dark_colors' => ThemeTokens::darkDefaults()])
            ->assertUnprocessable();
    }

    public function test_logo_and_icon_are_redrawn_served_publicly_and_removed(): void
    {
        Storage::fake('local');

        $this->actingAs($this->super)->post('/api/v1/system/appearance/logo', ['file' => UploadedFile::fake()->image('logo.png', 1600, 400)], ['Accept' => 'application/json'])->assertOk();
        $logo = $this->getJson('/api/v1/brand')->json('data.logo');
        $this->assertNotNull($logo);
        $this->get($logo)->assertOk();
        $this->assertSame([800, 200], array_slice((array) getimagesizefromstring((string) Storage::disk('local')->get((string) Storage::disk('local')->files('brand')[0])), 0, 2));

        $this->actingAs($this->super)->post('/api/v1/system/appearance/icon', ['file' => UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml')], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->actingAs($this->super)->deleteJson('/api/v1/system/appearance/logo')->assertOk()->assertJsonPath('data.files.logo', null);
        $this->get('/api/v1/brand/logo')->assertNotFound();
        $this->assertSame([], Storage::disk('local')->files('brand'));
    }

    public function test_each_person_keeps_their_light_dark_or_auto_choice(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->getJson('/api/v1/auth/me')->assertJsonPath('data.preferences.theme', 'dark');
        $this->assertSame('dark', $member->fresh()->theme, 'Quem não escolheu começa no escuro.');
        $this->actingAs($member)->putJson('/api/v1/me/preferences', ['theme' => 'auto'])->assertOk();
        $this->actingAs($member)->getJson('/api/v1/auth/me')->assertJsonPath('data.preferences.theme', 'auto');
        $this->actingAs($member)->putJson('/api/v1/me/preferences', ['theme' => 'dark'])->assertOk();
        $this->actingAs($member)->putJson('/api/v1/me/preferences', ['theme' => 'roxo'])->assertUnprocessable();
        $this->actingAs($member)->getJson('/api/v1/auth/me')->assertJsonPath('data.preferences.theme', 'dark');

        $client = PortalUser::factory()->create();
        $this->actingAs($client, 'portal')->putJson('/api/v1/portal/me/preferences', ['theme' => 'light'])->assertOk();
        $this->assertSame('light', $client->fresh()->theme);
        $this->assertFalse(AuditEvent::query()->where('action', 'user.updated')->where('resource_id', (string) $member->id)->exists(), 'O tema não polui a auditoria.');
    }
}
