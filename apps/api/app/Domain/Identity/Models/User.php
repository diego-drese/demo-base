<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Account;
use App\Domain\Notifications\Ports\Recipient;
use App\Domain\Shared\Audit\Audited;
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
 * @property bool $is_superadmin
 * @property ?string $home_path
 * @property bool $requires_mfa exigido da pessoa (além do super administrador e do perfil)
 * @property ?CarbonImmutable $avatar_updated_at
 * @property ?CarbonImmutable $last_login_at
 * @property ?string $two_factor_secret
 * @property ?list<string> $two_factor_recovery_codes
 * @property ?CarbonImmutable $two_factor_confirmed_at
 * @property-read ?Role $role
 */
class User extends Authenticatable implements Account, Recipient
{
    /** @use HasFactory<UserFactory> */
    use Audited, HasFactory, Notifiable;

    /** O MFA entra na auditoria como ação própria (ligou, desligou, zerou), não como coluna. */
    protected array $auditIgnored = ['two_factor_confirmed_at', 'theme'];

    /** @var array<string, class-string> */
    protected array $auditRelations = ['role_id' => Role::class];

    protected $fillable = ['name', 'email', 'password', 'active', 'role_id', 'home_path', 'requires_mfa'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    // is_superadmin fica fora do $fillable de propósito: só CreateSuperadmin e UpdateUser mexem, com a regra do ADR-019.
    protected $attributes = ['active' => true, 'is_superadmin' => false, 'requires_mfa' => false];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'requires_mfa' => 'boolean',
            'is_superadmin' => 'boolean',
            'last_login_at' => 'immutable_datetime',
            'avatar_updated_at' => 'immutable_datetime',
            // Segredo do MFA cifrado com a APP_KEY; códigos de recuperação só como hash.
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * O perfil para conferir permissões (ADR-035): vem do cache, não do banco, a cada requisição. Para mostrar ou editar
     * o perfil, use a relação `role`.
     */
    public function profile(): ?Role
    {
        return $this->role_id === null ? null : Role::cached((int) $this->role_id);
    }

    public function isAdministrator(): bool
    {
        return $this->profile()?->isAdministrator() === true;
    }

    /** Super administrador passa em tudo (ADR-019); os outros, o que o perfil concede. Sem perfil, nada. */
    public function grants(string $permission): bool
    {
        return $this->is_superadmin || $this->profile()?->grants($permission) === true;
    }

    /** Pode tudo: super administrador ou perfil Administrador. */
    public function canEverything(): bool
    {
        return $this->is_superadmin || $this->isAdministrator();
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

    public function guardName(): string
    {
        return 'web';
    }

    public function notificationEmail(): ?string
    {
        return $this->email;
    }

    public function canReceiveNotifications(): bool
    {
        return $this->active;
    }

    /** O super administrador também recebe os alertas da plataforma (ADR-029). */
    public function notificationAudiences(): array
    {
        return $this->is_superadmin ? ['user', 'superadmin'] : ['user'];
    }

    public function appUrl(): string
    {
        return rtrim((string) config('app.frontend_url'), '/');
    }

    /** Super administrador sempre; os outros, se o perfil exige ou se foi exigido da pessoa (ADR-019/021). */
    public function requiresMfa(): bool
    {
        return $this->is_superadmin || $this->requires_mfa || $this->profile()?->requires_mfa === true;
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}
