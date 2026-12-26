<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Quem entra no sistema (ADR-007/025): a equipe (`User`, guard `web`, app web) e o cliente do portal (`PortalUser`,
 * guard `portal`, app portal). Link de acesso, senha, MFA, sessões por aparelho, foto e auditoria valem para os dois.
 * Tipo novo de pessoa (motorista, investidor) = um model que implementa isto + guard + uma linha em Accounts::TYPES.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property ?string $password
 * @property bool $active
 * @property ?CarbonImmutable $avatar_updated_at
 * @property ?CarbonImmutable $last_login_at
 * @property ?string $two_factor_secret
 * @property ?list<string> $two_factor_recovery_codes
 * @property ?CarbonImmutable $two_factor_confirmed_at
 * @property string $theme auto | light | dark (padrão: dark)
 */
interface Account extends Authenticatable
{
    /** Tipo curto nas tabelas polimórficas e na auditoria: "user", "portal_user". */
    public function accountType(): string;

    /** O guard de sessão: "web", "portal". */
    public function guardName(): string;

    /** Endereço do app desta pessoa: os links dos e-mails apontam para ele. */
    public function appUrl(): string;

    /** MFA obrigatório para esta pessoa (sem ele, não entra). */
    public function requiresMfa(): bool;

    public function hasPassword(): bool;
}
