<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Account;
use App\Domain\Identity\Accounts;
use App\Domain\Identity\Exceptions\InvalidCredentials;
use App\Domain\Shared\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Entrar com e-mail e senha. Inativo, sem senha (ainda não fez o primeiro acesso) ou senha errada: a mesma recusa.
 */
final class LogInWithPassword
{
    public function __construct(private readonly LogIn $logIn, private readonly AuditLogger $audit) {}

    /** @param string $type tipo de conta (Accounts::TYPES): a equipe entra no app web, o cliente no portal */
    public function __invoke(string $email, string $password, Request $request, string $type = 'user'): Account
    {
        $user = Accounts::query($type)->where('email', mb_strtolower(trim($email)))->first();

        if (! $user instanceof Account || ! $user->active || ! $user->hasPassword() || ! Hash::check($password, (string) $user->password)) {
            // Sem dizer o motivo para quem tenta; a auditoria guarda o e-mail digitado.
            $this->audit->record('auth.login_failed', $user, metadata: ['email' => mb_substr(mb_strtolower(trim($email)), 0, 200)], actor: false);

            throw new InvalidCredentials;
        }

        ($this->logIn)($user, $request);

        return $user;
    }
}
