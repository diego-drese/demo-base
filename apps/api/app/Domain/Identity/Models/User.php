<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Quem opera o sistema (a equipe): só ela fica nesta tabela (ADR-007). O cliente do portal tem tabela e login próprios.
 * Sem senha = ainda não fez o primeiro acesso (entra pelo link de acesso e escolhe a senha).
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property ?string $password
 * @property bool $active
 * @property ?int $role_id
 * @property ?string $home_path
 * @property ?CarbonImmutable $avatar_updated_at
 * @property ?CarbonImmutable $last_login_at
 * @property-read ?Role $role
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'active', 'role_id', 'home_path'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'last_login_at' => 'immutable_datetime',
            'avatar_updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isAdministrator(): bool
    {
        return $this->role?->isAdministrator() === true;
    }

    /** O que o perfil concede. Sem perfil, nada. */
    public function grants(string $permission): bool
    {
        return $this->role?->grants($permission) === true;
    }

    public function hasPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    /** Tipo curto nas tabelas polimórficas (login_links), nunca o nome da classe. */
    public function accountType(): string
    {
        return 'user';
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
