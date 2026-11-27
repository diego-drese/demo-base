<?php

declare(strict_types=1);

namespace App\Domain\Notifications\Enums;

enum Channel: string
{
    case InApp = 'in_app';
    case Email = 'email';
    case Push = 'push';

    public function label(): string
    {
        return match ($this) {
            self::InApp => 'No sistema',
            self::Email => 'E-mail',
            self::Push => 'No aparelho (push)',
        };
    }
}
