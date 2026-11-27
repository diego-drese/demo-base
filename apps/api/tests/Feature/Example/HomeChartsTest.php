<?php

declare(strict_types=1);

namespace Tests\Feature\Example;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** EXEMPLO (ADR-032): uma permissão que muda o que o Início mostra. */
final class HomeChartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_example_charts_on_the_home_follow_the_permission(): void
    {
        $role = Role::query()->create(['key' => 'vendas', 'name' => 'Vendas', 'permissions' => ['example.contacts.view']]);
        $bia = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($bia)->getJson('/api/v1/example/home-charts')->assertForbidden();

        $role->update(['permissions' => ['example.contacts.view', 'example.dashboard.view']]);
        $this->actingAs($bia->fresh())->getJson('/api/v1/example/home-charts')->assertOk()->assertJsonStructure(['data' => ['total', 'by_month']]);
        $this->assertDatabaseHas('permissions', ['name' => 'example.dashboard.view', 'label' => 'Ver os gráficos de contatos no Início']);
    }
}
