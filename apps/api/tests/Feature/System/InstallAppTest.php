<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Bloco 20 (ADR-034): o sistema instalado como app. O manifesto e os ícones saem da aparência da instalação. */
final class InstallAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('local');
    }

    public function test_each_app_has_its_manifest_with_the_brand_without_login(): void
    {
        $web = $this->get('/api/v1/brand/manifest.webmanifest?app=web')->assertOk()->assertHeader('Content-Type', 'application/manifest+json');
        $name = $this->getJson('/api/v1/brand')->json('data.product_name');
        $this->assertSame($name, $web->json('name'));
        $this->assertSame(['/', '/', 'standalone'], [$web->json('start_url'), $web->json('scope'), $web->json('display')]);
        $this->assertSame(['192x192', '512x512', '512x512'], array_column($web->json('icons'), 'sizes'));
        $this->assertSame('maskable', $web->json('icons.2.purpose'));

        $portal = $this->get('/api/v1/brand/manifest.webmanifest?app=portal')->assertOk();
        $this->assertSame("{$name} — Portal", $portal->json('name'), 'A equipe e o portal são dois apps no aparelho.');

        config(['pwa.apps.web.shortcuts' => [['name' => 'Contatos', 'url' => '/cadastros/contatos']]]);
        $this->assertSame('/cadastros/contatos', $this->get('/api/v1/brand/manifest.webmanifest?app=web')->json('shortcuts.0.url'));
        // App desconhecido: o da equipe.
        $this->assertSame($name, $this->get('/api/v1/brand/manifest.webmanifest?app=outro')->json('name'));
    }

    public function test_the_icons_are_light_pngs_of_the_right_size_even_without_an_uploaded_icon(): void
    {
        foreach (['192' => 192, '512' => 512, 'apple-180' => 180, 'maskable-512' => 512] as $variant => $side) {
            $response = $this->get("/api/v1/brand/app-icon/{$variant}.png")->assertOk()->assertHeader('Content-Type', 'image/png');
            $bytes = (string) $response->streamedContent();
            $info = (array) getimagesizefromstring($bytes);
            $this->assertSame([$side, $side, IMAGETYPE_PNG], [$info[0], $info[1], $info[2]], (string) $variant);
            $this->assertLessThan(40_000, strlen($bytes), "O ícone {$variant} precisa ser leve (".strlen($bytes).' bytes).');
        }
        $this->get('/api/v1/brand/app-icon/1024.png')->assertNotFound();
    }

    public function test_the_icons_follow_the_uploaded_icon_and_are_generated_once_per_version(): void
    {
        $super = User::factory()->create();
        $super->forceFill(['is_superadmin' => true])->save();
        $version = fn () => $this->getJson('/api/v1/brand')->json('data.version');

        $before = $version();
        $this->get('/api/v1/brand/app-icon/512.png?v='.$before)->assertOk()->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
        $this->assertCount(1, Storage::disk('local')->files('brand/app-icons'));
        $this->get('/api/v1/brand/app-icon/512.png?v='.$before)->assertOk();
        $this->assertCount(1, Storage::disk('local')->files('brand/app-icons'), 'Gerado uma vez só.');

        // O ícone enviado em Aparência aceita até 512 px e vira os ícones do app; os da versão antiga saem.
        $this->actingAs($super)->post('/api/v1/system/appearance/icon', ['file' => UploadedFile::fake()->image('icone.png', 900, 900)], ['Accept' => 'application/json'])->assertOk();
        $icon = Storage::disk('local')->files('brand');
        $this->assertSame([512, 512], array_slice((array) getimagesizefromstring((string) Storage::disk('local')->get((string) collect($icon)->first(fn ($f) => str_contains($f, 'icon-')))), 0, 2));
        $after = $version();
        $this->assertNotSame($before, $after);
        $this->assertStringContainsString('v='.$after, $this->get('/api/v1/brand/manifest.webmanifest')->json('icons.0.src'));
        $this->get('/api/v1/brand/app-icon/192.png?v='.$after)->assertOk();
        $this->assertSame([$after.'-192.png'], array_map('basename', Storage::disk('local')->files('brand/app-icons')));
    }
}
