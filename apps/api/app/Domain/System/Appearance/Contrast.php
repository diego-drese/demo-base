<?php

declare(strict_types=1);

namespace App\Domain\System\Appearance;

/**
 * Contraste WCAG 2.x (base: seadv2/rodaro). Um tema só é salvo se os pares críticos continuam legíveis: uma marca nunca
 * deixa o sistema impossível de ler.
 */
final class Contrast
{
    /** [frente, fundo, mínimo, descrição] */
    public const array CRITICAL_PAIRS = [
        ['text_primary', 'background_page', 4.5, 'Texto principal sobre o fundo'],
        ['text_primary', 'background_surface', 4.5, 'Texto principal sobre os cartões'],
        ['text_primary', 'background_elevated', 4.5, 'Texto principal sobre a superfície elevada'],
        ['text_secondary', 'background_surface', 4.5, 'Texto secundário sobre os cartões'],
        ['text_muted', 'background_surface', 3.0, 'Texto discreto sobre os cartões'],
        ['action_primary_text', 'action_primary', 4.5, 'Texto do botão principal'],
        ['action_primary', 'background_surface', 3.0, 'Botão principal (links) sobre os cartões'],
        ['brand_accent', 'background_surface', 3.0, 'Destaque sobre os cartões'],
        ['danger', 'background_surface', 3.0, 'Erro sobre os cartões'],
    ];

    public static function ratio(string $foreground, string $background): float
    {
        $a = self::luminance($foreground);
        $b = self::luminance($background);

        return round((max($a, $b) + 0.05) / (min($a, $b) + 0.05), 2);
    }

    /**
     * @param  array<string, string>  $tokens
     * @return list<array{pair: string, ratio: float, minimum: float}>
     */
    public static function failures(array $tokens): array
    {
        $failures = [];
        foreach (self::CRITICAL_PAIRS as [$foreground, $background, $minimum, $description]) {
            $ratio = self::ratio($tokens[$foreground], $tokens[$background]);
            if ($ratio < $minimum) {
                $failures[] = ['pair' => $description, 'ratio' => $ratio, 'minimum' => $minimum];
            }
        }

        return $failures;
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(static fn (string $channel) => self::linear(hexdec($channel) / 255), str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private static function linear(float $channel): float
    {
        return $channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
    }
}
