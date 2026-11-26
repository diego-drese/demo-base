<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Identity\Actions;

use App\Domain\Identity\Actions\RevokeUserSessions;
use App\Domain\Identity\Mfa;
use App\Domain\Identity\Models\User;
use App\Http\Panel\Action;
use App\Http\Panel\Outcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Zerar o MFA de quem perdeu o celular e os códigos de recuperação. Só o super administrador (ADR-019). A pessoa sai
 * de todos os aparelhos e, se for obrigada a ter MFA, configura de novo ao entrar.
 *
 * @extends Action<User>
 */
final class ResetMfa extends Action
{
    public bool $destructive = true;

    public function key(): string
    {
        return 'zerar-mfa';
    }

    public function label(): string
    {
        return 'Zerar MFA';
    }

    public function explanation(): ?string
    {
        return 'Para quem perdeu o celular e os códigos de recuperação. A pessoa sai de todos os aparelhos e configura o MFA de novo ao entrar (se for obrigatório para ela).';
    }

    public function button(): string
    {
        return 'Zerar o MFA';
    }

    public function permission(): ?string
    {
        return 'system.panel';
    }

    public function visible(User $user, ?Model $record): bool
    {
        return $record === null || app(Mfa::class)->enabled($record);
    }

    public function run(User $user, Collection $records, array $data): Outcome
    {
        $records->each(fn (User $one) => app(Mfa::class)->reset($one));
        app(RevokeUserSessions::class)($user, $records);

        return Outcome::done('MFA zerado.');
    }
}
