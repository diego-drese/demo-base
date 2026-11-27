<?php

declare(strict_types=1);

namespace Tests\Feature\Help;

use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bloco 18: a ajuda de cada tela e a central de ajuda (ADR-032). */
final class HelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_screen_has_its_help_text(): void
    {
        /** @var list<class-string<resource<Model>>> $resources */
        $resources = config('screens.resources');
        $web = [...config('help.screens.web'), ...array_map(fn (string $class) => $class::key(), $resources)];
        foreach ($web as $key) {
            $this->assertFileExists(resource_path("manual/web/telas/{$key}.md"), "A tela {$key} não tem ajuda.");
        }
        foreach (config('help.screens.portal') as $key) {
            $this->assertFileExists(resource_path("manual/portal/telas/{$key}.md"), "A tela {$key} do portal não tem ajuda.");
        }
        foreach (['web', 'portal'] as $app) {
            foreach (array_keys(config("help.pages.{$app}")) as $page) {
                $this->assertFileExists(resource_path("manual/{$app}/{$page}.md"));
            }
        }
    }

    public function test_the_screen_help_and_the_manual_open_for_who_is_logged_in(): void
    {
        $ana = User::factory()->create();
        $this->getJson('/api/v1/help/screens/usuarios')->assertUnauthorized();

        $html = $this->actingAs($ana)->getJson('/api/v1/help/screens/usuarios')->assertOk()->json('data.html');
        $this->assertStringContainsString('<h1>Usuários</h1>', $html);
        $this->assertStringContainsString('href="/administracao/perfis"', $html, 'Links do sistema continuam.');
        $this->assertStringNotContainsString('{produto}', $html);
        $this->actingAs($ana)->getJson('/api/v1/help/screens/nao-existe')->assertNotFound();
        $this->actingAs($ana)->getJson('/api/v1/help/screens/..%2Fsegredo')->assertNotFound();

        $manual = $this->actingAs($ana)->getJson('/api/v1/help/manual')->assertOk();
        $manual->assertJsonPath('data.current', 'inicio')->assertJsonPath('data.pages.1.key', 'primeiros-passos');
        $this->actingAs($ana)->getJson('/api/v1/help/manual/perfis-e-permissoes')->assertOk()->assertJsonPath('data.current', 'perfis-e-permissoes');
        $this->actingAs($ana)->getJson('/api/v1/help/manual/nao-existe')->assertNotFound();
    }

    public function test_the_portal_has_its_own_help(): void
    {
        $carla = PortalUser::factory()->create();
        $this->actingAs($carla, 'portal')->getJson('/api/v1/portal/help/manual')->assertOk()->assertJsonPath('data.pages.0.title', 'Como usar o portal');
        $this->actingAs($carla, 'portal')->getJson('/api/v1/portal/help/screens/perfil')->assertOk();
        $this->actingAs($carla, 'portal')->getJson('/api/v1/portal/help/screens/usuarios')->assertNotFound();
    }
}
