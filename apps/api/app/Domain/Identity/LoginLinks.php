<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\LoginLink;
use App\Domain\Identity\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Links de uso único (base: LoginLinks do seadv2): token aleatório de 64 caracteres, só o sha256 no banco, validade
 * curta e consumo atômico. O login só acontece DEPOIS de conferir validade e uso.
 */
final class LoginLinks
{
    /** @return array{0: string, 1: LoginLink} o token em claro (vai só no link) e o registro */
    public function issue(User $account, string $purpose, int $minutes, ?int $subjectId = null): array
    {
        $token = Str::random(64);

        $link = LoginLink::query()->create([
            'user_type' => $account->accountType(),
            'user_id' => $account->id,
            'token_hash' => hash('sha256', $token),
            'purpose' => $purpose,
            'subject_id' => $subjectId,
            'expires_at' => CarbonImmutable::now()->addMinutes($minutes),
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
        ]);

        return [$token, $link];
    }

    /** Confere sem gastar (para a tela mostrar o nome e se é primeiro acesso). */
    public function peek(string $token, string $purpose): ?LoginLink
    {
        return LoginLink::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /** Gasta o link: só um pedido ganha, mesmo dois ao mesmo tempo. */
    public function consume(string $token, string $purpose): ?LoginLink
    {
        $link = $this->peek($token, $purpose);
        if ($link === null) {
            return null;
        }

        $updated = LoginLink::query()->whereKey($link->id)->whereNull('used_at')->update(['used_at' => now()]);

        return $updated === 1 ? $link->refresh() : null;
    }
}
