<?php

declare(strict_types=1);

namespace App\Domain\Terms;

use Illuminate\Http\Request;

/**
 * Os fronts que usam a API (config/terms.php, ADR-030): cada documento vale para um deles ou para "Todos". O app diz
 * quem é pelo cabeçalho X-Front; sem ele (ou com um que não é do tipo de conta), vale o primeiro front daquele tipo.
 */
final class Fronts
{
    public const string HEADER = 'X-Front';

    /** @return array<string, array{label: string, account: string}> */
    public static function all(): array
    {
        return (array) config('terms.fronts');
    }

    public static function everyone(): string
    {
        return (string) config('terms.all.key', 'todos');
    }

    /** @return array<string, string> chave => rótulo, com "Todos" no fim (o select da tela) */
    public static function options(): array
    {
        return [...array_map(static fn (array $front) => $front['label'], self::all()), self::everyone() => (string) config('terms.all.label', 'Todos')];
    }

    public static function label(?string $audience): string
    {
        return self::options()[$audience] ?? (string) $audience;
    }

    public static function exists(string $audience): bool
    {
        return array_key_exists($audience, self::options());
    }

    /** @return list<string> os valores de `audience` que alcançam este front */
    public static function reaching(string $front): array
    {
        return [$front, self::everyone()];
    }

    /** @return list<string> os tipos de conta que um documento alcança */
    public static function accountTypes(string $audience): array
    {
        $fronts = $audience === self::everyone() ? self::all() : array_intersect_key(self::all(), [$audience => true]);

        return array_values(array_unique(array_column($fronts, 'account')));
    }

    /** O front desta requisição, para quem entra com este tipo de conta. */
    public static function of(Request $request, string $accountType): string
    {
        $asked = (string) $request->header(self::HEADER, '');
        $fronts = self::all();
        if (isset($fronts[$asked]) && $fronts[$asked]['account'] === $accountType) {
            return $asked;
        }
        foreach ($fronts as $key => $front) {
            if ($front['account'] === $accountType) {
                return $key;
            }
        }

        return $accountType;
    }

    /** O documento vale para quem está neste front? */
    public static function covers(string $audience, string $front): bool
    {
        return $audience === self::everyone() || $audience === $front;
    }
}
