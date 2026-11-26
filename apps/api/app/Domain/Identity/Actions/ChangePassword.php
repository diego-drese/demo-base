<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\Hash;

/**
 * Trocar a própria senha: confere a atual e encerra as sessões dos OUTROS aparelhos (quem tinha a senha antiga sai).
 * A senha nova já chega validada pela PasswordPolicy.
 */
final class ChangePassword
{
    public function __construct(private readonly DeviceSessions $sessions, private readonly AuditLogger $audit) {}

    public function __invoke(User $user, string $current, string $new, ?int $keepSessionId): int
    {
        if (! $user->hasPassword() || ! Hash::check($current, (string) $user->password)) {
            throw new DomainException('A senha atual não confere.');
        }

        $user->forceFill(['password' => $new])->save();
        $this->audit->record('auth.password_changed', $user);

        return $this->sessions->revokeAll($user, 'password_changed', $keepSessionId);
    }
}
