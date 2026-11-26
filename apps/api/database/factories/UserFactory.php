<?php

namespace Database\Factories;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** O User mora no módulo Identity (ADR-016), fora do App\Models que o Laravel procuraria. */
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /** Ainda não fez o primeiro acesso (sem senha). */
    public function withoutPassword(): static
    {
        return $this->state(fn () => ['password' => null]);
    }

    /** Com o perfil Administrador (pode tudo). */
    public function administrator(): static
    {
        return $this->state(fn () => ['role_id' => Role::administrator()->id]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
