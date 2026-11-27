<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Account;
use App\Domain\Notifications\Ports\Recipient;
use App\Domain\Shared\Audit\Audited;
use Carbon\CarbonImmutable;
use Database\Factories\PortalUserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * O cliente da empresa, que entra pelo portal (ADR-007/025): tabela, guard (`portal`) e app próprios. Nunca passa no
 * login da equipe, nem a equipe no dele. Nasce pela tela "Clientes do portal" e recebe o link de primeiro acesso.
 * O projeto renomeia para o nome do negócio (customers, drivers...) se quiser.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property ?string $password
 * @property bool $active
 * @property ?string $phone
 * @property ?string $google_id
 * @property ?CarbonImmutable $avatar_updated_at
 * @property ?CarbonImmutable $last_login_at
 * @property ?string $two_factor_secret
 * @property ?list<string> $two_factor_recovery_codes
 * @property ?CarbonImmutable $two_factor_confirmed_at
 */
final class PortalUser extends Authenticatable implements Account, Recipient
{
    /** @use HasFactory<PortalUserFactory> */
    use Audited, HasFactory;

    protected $fillable = ['name', 'email', 'password', 'active', 'phone'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'google_id'];

    protected $attributes = ['active' => true];

    protected array $auditIgnored = ['two_factor_confirmed_at', 'google_id', 'theme'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'avatar_updated_at' => 'immutable_datetime',
            'last_login_at' => 'immutable_datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'immutable_datetime',
        ];
    }

    public function accountType(): string
    {
        return 'portal_user';
    }

    public function guardName(): string
    {
        return 'portal';
    }

    public function notificationEmail(): ?string
    {
        return $this->email;
    }

    public function canReceiveNotifications(): bool
    {
        return $this->active;
    }

    public function notificationAudiences(): array
    {
        return ['portal_user'];
    }

    public function appUrl(): string
    {
        return rtrim((string) config('app.portal_url'), '/');
    }

    /** No portal o MFA é opcional (o cliente liga em "Meu perfil"). */
    public function requiresMfa(): bool
    {
        return false;
    }

    public function hasPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    protected static function newFactory(): PortalUserFactory
    {
        return PortalUserFactory::new();
    }
}
