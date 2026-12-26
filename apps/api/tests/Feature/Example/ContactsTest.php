<?php

declare(strict_types=1);

namespace Tests\Feature\Example;

use App\Domain\Example\Models\Contact;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Bloco 12: o exemplo Contatos (ADR-026). Todos os tipos de campo, regras no domínio, painel. */
final class ContactsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrator()->create();
    }

    /** @return array<string, mixed> */
    private function valid(array $overrides = []): array
    {
        return [
            'kind' => 'person', 'name' => 'Ana Souza', 'document' => '52998224725', 'email' => 'Ana@Exemplo.com', 'phone' => '51999998888',
            'postal_code' => '90010000', 'street' => 'Rua X', 'district' => 'Centro', 'state_id' => 43, 'city_id' => 4314902,
            'tags' => ['cliente', 'vip'], 'credit_limit_cents' => 150000, 'born_on' => '1990-05-10',
            'notes' => '<p>Oi <strong>forte</strong></p><script>alert(1)</script>', ...$overrides,
        ];
    }

    public function test_a_contact_is_saved_with_every_kind_of_field(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/resources/contatos/actions/novo', $this->valid())->assertOk();

        $contact = Contact::query()->sole();
        $this->assertSame('ana@exemplo.com', $contact->email);
        $this->assertSame(['cliente', 'vip'], $contact->tags);
        $this->assertSame(150000, $contact->credit_limit_cents);
        $this->assertSame('1990-05-10', $contact->born_on->toDateString());
        $this->assertStringNotContainsString('script', (string) $contact->notes);
        $this->assertStringContainsString('<strong>forte</strong>', (string) $contact->notes);

        $row = $this->actingAs($this->admin)->getJson('/api/v1/resources/contatos')->assertOk()->json('data.0');
        $this->assertSame('Porto Alegre · RS', $row['place']);
    }

    public function test_the_domain_refuses_an_invalid_or_repeated_document_and_a_city_of_another_state(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/resources/contatos/actions/novo', $this->valid(['document' => '52998224700']))
            ->assertUnprocessable()->assertJsonPath('message', 'CPF inválido.');
        $this->actingAs($this->admin)->postJson('/api/v1/resources/contatos/actions/novo', $this->valid(['kind' => 'company']))
            ->assertUnprocessable()->assertJsonPath('message', 'CNPJ inválido.');
        $this->actingAs($this->admin)->postJson('/api/v1/resources/contatos/actions/novo', $this->valid(['city_id' => 4205407]))
            ->assertUnprocessable()->assertJsonValidationErrors('city_id');

        $this->actingAs($this->admin)->postJson('/api/v1/resources/contatos/actions/novo', $this->valid())->assertOk();
        $this->actingAs($this->admin)->postJson('/api/v1/resources/contatos/actions/novo', $this->valid(['name' => 'Outra']))
            ->assertUnprocessable()->assertJsonPath('message', 'Já existe um contato com este documento.');
    }

    public function test_search_pills_and_filters(): void
    {
        Contact::factory()->create(['kind' => 'company', 'name' => 'Empresa Sul', 'document' => '11222333000181', 'state_id' => 42, 'city_id' => 4205407, 'tags' => ['fornecedor']]);
        Contact::factory()->create(['kind' => 'person', 'name' => 'Pessoa Norte', 'document' => '52998224725', 'state_id' => 43, 'city_id' => 4314902, 'tags' => []]);
        $names = fn (string $query) => collect($this->actingAs($this->admin)->getJson('/api/v1/resources/contatos?'.$query)->assertOk()->json('data'))->pluck('name.text')->all();

        $this->assertSame(['Empresa Sul'], $names('situacao=empresas'));
        $this->assertSame(['Pessoa Norte'], $names('busca=529.982'));
        $this->assertSame(['Empresa Sul'], $names('estado=42'));
        $this->assertSame(['Empresa Sul'], $names('etiqueta=fornecedor'));
    }

    public function test_history_shows_the_city_name_and_delete_is_soft(): void
    {
        $super = User::factory()->create();
        $super->forceFill(['is_superadmin' => true])->save();
        $contact = Contact::factory()->create(['state_id' => 43, 'city_id' => 4314902]);
        $contact->update(['city_id' => 4304606, 'state_id' => 43]);

        $history = $this->actingAs($super)->getJson('/api/v1/audit/history/contact/'.$contact->id)->assertOk()->json('data.0.changes');
        $this->assertSame([['field' => 'Cidade', 'before' => 'Porto Alegre · RS', 'after' => 'Canoas · RS']], $history);

        $this->actingAs($this->admin)->postJson('/api/v1/resources/contatos/actions/excluir', ['ids' => [$contact->id]])->assertOk();
        $this->assertSoftDeleted($contact);
        $this->assertTrue(AuditEvent::query()->where('action', 'contact.removed')->exists());
    }

    public function test_photo_is_stored_privately_and_served_to_who_sees_contacts(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin)->post('/api/v1/resources/contatos/actions/novo', $this->valid(['photo' => UploadedFile::fake()->image('foto.jpg', 100, 100)]), ['Accept' => 'application/json'])->assertOk();
        $contact = Contact::query()->sole();

        $this->actingAs($this->admin)->get('/api/v1/example/contacts/'.$contact->id.'/photo')->assertOk();
        $this->actingAs(User::factory()->create())->get('/api/v1/example/contacts/'.$contact->id.'/photo')->assertForbidden();
    }

    public function test_the_dashboard_counts_and_needs_the_permission(): void
    {
        // Cadastrados agora (a fábrica espalha as datas pelos últimos meses): o calendário de atividade conta os 4 em hoje.
        Contact::factory()->count(3)->create(['kind' => 'person', 'state_id' => 43, 'city_id' => 4314902, 'tags' => ['vip'], 'credit_limit_cents' => 1000, 'created_at' => now()]);
        Contact::factory()->create(['kind' => 'company', 'document' => '11222333000181', 'state_id' => 42, 'city_id' => 4205407, 'tags' => [], 'credit_limit_cents' => 0, 'created_at' => now()]);
        $viewer = User::factory()->create(['role_id' => Role::query()->create(['key' => 'leitura', 'name' => 'Leitura', 'permissions' => ['example.contacts.view']])->id]);

        $summary = $this->actingAs($viewer)->getJson('/api/v1/example/contacts/summary')->assertOk()->json('data');
        $this->assertSame([4, 3, 1, 3000], [$summary['total'], $summary['people'], $summary['companies'], $summary['credit_limit_cents']]);
        $this->assertSame(['RS', 'SC'], $summary['by_state']['labels']);
        // O calendário de atividade: 26 semanas, e os cadastros de hoje somados no dia de hoje.
        $this->assertSame(26, $summary['by_day']['weeks']);
        $this->assertSame([['date' => $summary['by_day']['to'], 'count' => 4]], $summary['by_day']['days']);
        $this->assertSame(3, $summary['by_tag']['data'][array_search('VIP', $summary['by_tag']['labels'], true)]);

        $this->actingAs(User::factory()->create())->getJson('/api/v1/example/contacts/summary')->assertForbidden();
    }
}
