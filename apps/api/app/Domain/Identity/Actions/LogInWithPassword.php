<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Exceptions\InvalidCredentials;
use App\Domain\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Entrar com e-mail e senha. Inativo, sem senha (ainda não fez o primeiro acesso) ou senha errada: a mesma recusa.
 */
final class LogInWithPassword
{
    public function __construct(private readonly LogIn $logIn) {}

    public function __invoke(string $email, string $password, Request $request): User
    {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($user === null || ! $user->active || ! $user->hasPassword() || ! Hash::check($password, (string) $user->password)) {
            throw new InvalidCredentials;
        }

        ($this->logIn)($user, $request);

        return $user;
    }
}
