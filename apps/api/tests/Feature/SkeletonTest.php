<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bloco 1 (esqueleto): a API sobe, conversa com MySQL e Redis, e Horizon/Pulse ficam fechados. */
final class SkeletonTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_answers_with_database_and_redis(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_module_routes_are_mounted_under_api_v1(): void
    {
        $this->getJson('/api/v1/system')
            ->assertOk()
            ->assertJsonPath('name', config('app.name'))
            ->assertJsonPath('timezone', config('app.display_timezone'));
    }

    public function test_csrf_cookie_lives_under_api(): void
    {
        $this->get('/api/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
    }

    public function test_api_errors_are_json(): void
    {
        $this->get('/api/v1/nao-existe')->assertNotFound()->assertHeader('content-type', 'application/json');
    }

    public function test_horizon_and_pulse_are_closed_outside_local(): void
    {
        $this->get('/horizon')->assertForbidden();
        $this->get('/pulse')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/horizon')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/pulse')->assertForbidden();
    }
}
