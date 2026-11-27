<?php

declare(strict_types=1);

namespace App\Domain\Terms\Enums;

/** Para qual front um documento vale (ADR-030): a equipe, o portal do cliente ou os dois. */
enum Audience: string
{
    case Team = 'user';
    case Portal = 'portal_user';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Team => 'Equipe',
            self::Portal => 'Portal do cliente',
            self::All => 'Equipe e portal',
        };
    }

    /** Vale para quem entra com este tipo de conta ("user", "portal_user")? */
    public function covers(string $accountType): bool
    {
        return $this === self::All || $this->value === $accountType;
    }

    /**
     * Os tipos de conta que este documento alcança.
     *
     * @return list<string>
     */
    public function accountTypes(): array
    {
        return $this === self::All ? [self::Team->value, self::Portal->value] : [$this->value];
    }

    /**
     * Os valores que alcançam este tipo de conta (para filtrar no banco).
     *
     * @return list<string>
     */
    public static function reaching(string $accountType): array
    {
        return [$accountType, self::All->value];
    }
}
