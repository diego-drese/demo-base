<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use Illuminate\Validation\Rules\Password;

/**
 * Regra de senha da instalação (ADR-008): tamanho mínimo e, se ligado, recusa senha que já vazou na internet
 * (consulta o haveibeenpwned por k-anonimato: só os 5 primeiros caracteres do hash saem daqui).
 * Configurável em config/identity.php (PASSWORD_MIN_LENGTH, PASSWORD_UNCOMPROMISED).
 */
final class PasswordPolicy
{
    public static function rule(): Password
    {
        $rule = Password::min((int) config('identity.password.min_length', 8));

        return config('identity.password.uncompromised', false) ? $rule->uncompromised() : $rule;
    }

    /** Para a tela dizer a regra antes de a pessoa errar. */
    public static function hint(): string
    {
        $hint = 'Pelo menos '.(int) config('identity.password.min_length', 8).' caracteres.';

        return config('identity.password.uncompromised', false) ? $hint.' Não use uma senha que já vazou em outro site.' : $hint;
    }
}
