<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\PortalUser;
use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Os tipos de conta (ADR-025): tipo curto → model e guard. */
final class Accounts
{
    /** @var array<string, array{model: class-string<Model&Account>, guard: string}> */
    public const array TYPES = [
        'user' => ['model' => User::class, 'guard' => 'web'],
        'portal_user' => ['model' => PortalUser::class, 'guard' => 'portal'],
    ];

    /** @return class-string<Model&Account> */
    public static function model(string $type): string
    {
        return self::TYPES[$type]['model'] ?? throw new \InvalidArgumentException("Tipo de conta desconhecido: {$type}");
    }

    /** @return Builder<Model> */
    public static function query(string $type): Builder
    {
        return self::model($type)::query();
    }

    public static function find(string $type, int|string $id): ?Account
    {
        $found = self::query($type)->find($id);

        return $found instanceof Account ? $found : null;
    }

    /** Quem está logado nesta requisição, em qualquer guard (equipe primeiro). */
    public static function current(): ?Account
    {
        // O guard em uso nesta requisição (o auth:sanctum da equipe ou o auth:portal), e depois cada um.
        $default = Auth::user();
        if ($default instanceof Account) {
            return $default;
        }
        foreach (self::TYPES as $type) {
            $user = Auth::guard($type['guard'])->user();
            if ($user instanceof Account) {
                return $user;
            }
        }

        return null;
    }
}
