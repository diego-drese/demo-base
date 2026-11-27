<?php

declare(strict_types=1);

namespace App\Support\Cache;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * O cache da aplicação (ADR-035), por grupos de `config/app_cache.php`, sempre no Redis.
 *
 *     AppCache::remember('menu', "web:{$role}", fn () => ...);   // lê do cache ou calcula e guarda
 *     AppCache::forget('menu');                                   // o grupo inteiro (o dado mudou)
 *     AppCache::forget('perfis', "role:{$id}");                   // uma chave só
 *
 * Cada grupo tem uma VERSÃO na chave (`app:menu:v3:web:2`). Limpar o grupo é trocar a versão: as chaves antigas deixam
 * de ser lidas e somem pelo TTL. Assim não é preciso varrer o Redis (nem apagar sessões, filas, travas e o batimento
 * da fila, que estão no mesmo Redis) e a limpeza é instantânea e atômica
 * (INCR do Redis).
 */
final class AppCache
{
    private const string PREFIX = 'app:';

    public static function remember(string $group, string $key, Closure $compute): mixed
    {
        return Cache::remember(self::key($group, $key), self::ttl($group), $compute);
    }

    /** Sem chave: o grupo inteiro. */
    public static function forget(string $group, ?string $key = null): void
    {
        self::ttl($group);
        // Dentro de uma transação, só depois do commit: antes, outra requisição leria o banco velho e guardaria de novo.
        DB::afterCommit(static function () use ($group, $key): void {
            if ($key !== null) {
                Cache::forget(self::key($group, $key));

                return;
            }
            Cache::increment(self::PREFIX.$group.':version');
            Cache::forever(self::PREFIX.$group.':cleared_at', now()->toIso8601String());
        });
    }

    public static function forgetAll(): void
    {
        foreach (array_keys(self::groups()) as $group) {
            self::forget($group);
        }
    }

    /** @return array<string, array{label: string, description: string, ttl: int}> */
    public static function groups(): array
    {
        return (array) config('app_cache.groups');
    }

    /** Quando o grupo foi limpo pela última vez (por quem mudou o dado ou na tela), ou null. */
    public static function clearedAt(string $group): ?string
    {
        $value = Cache::get(self::PREFIX.$group.':cleared_at');

        return is_string($value) ? $value : null;
    }

    private static function key(string $group, string $key): string
    {
        return self::PREFIX.$group.':v'.self::version($group).':'.$key;
    }

    private static function version(string $group): int
    {
        return (int) Cache::get(self::PREFIX.$group.':version', 0);
    }

    private static function ttl(string $group): int
    {
        $config = self::groups()[$group] ?? throw new InvalidArgumentException("Grupo de cache desconhecido: {$group} (config/app_cache.php).");

        return (int) $config['ttl'];
    }
}
