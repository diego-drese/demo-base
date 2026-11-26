<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Example\Enums\ContactKind;
use App\Domain\Example\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Contatos de mentira para o dev e os testes (EXEMPLO). Documento sempre válido.
 *
 * @extends Factory<Contact>
 */
final class ContactFactory extends Factory
{
    protected $model = Contact::class;

    /** Algumas capitais (código do IBGE da cidade => do estado). */
    private const array CITIES = [4314902 => 43, 4205407 => 42, 4106902 => 41, 3550308 => 35, 3304557 => 33, 3106200 => 31, 5300108 => 53, 2927408 => 29];

    public function definition(): array
    {
        $company = fake()->boolean(35);
        $city = fake()->randomElement(array_keys(self::CITIES));

        return [
            'kind' => $company ? ContactKind::Company : ContactKind::Person,
            'name' => $company ? fake('pt_BR')->company() : fake('pt_BR')->name(),
            'document' => $company ? fake('pt_BR')->cnpj(false) : fake('pt_BR')->cpf(false),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '519'.fake()->numerify('########'),
            'state_id' => self::CITIES[$city],
            'city_id' => $city,
            'tags' => fake()->randomElements(array_keys(Contact::TAGS), fake()->numberBetween(0, 2)),
            'credit_limit_cents' => fake()->numberBetween(0, 50) * 10000,
            'born_on' => fake()->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'created_at' => fake()->dateTimeBetween('-5 months', 'now'),
        ];
    }
}
