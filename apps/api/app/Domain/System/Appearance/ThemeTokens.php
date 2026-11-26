<?php

declare(strict_types=1);

namespace App\Domain\System\Appearance;

/**
 * As cores da identidade visual (ADR-028; base: rodaro e seadv2): cada uma com a variável CSS do packages/brand, o
 * rótulo da tela e o padrão. Valor sempre #RRGGBB: CSS livre nunca chega à página.
 *
 * Os temas prontos (PRESETS) vêm com o claro e o escuro. Os fundos, textos e status são os mesmos em todos (já
 * conferidos no contraste); o que muda é a marca, o destaque e o botão.
 */
final class ThemeTokens
{
    /** chave => [variável CSS, rótulo] */
    public const array TOKENS = [
        'brand_primary' => ['--brand-primary', 'Marca: primária'],
        'brand_secondary' => ['--brand-secondary', 'Marca: secundária'],
        'brand_accent' => ['--brand-accent', 'Marca: destaque'],
        'background_page' => ['--bg-page', 'Fundo da página'],
        'background_surface' => ['--bg-surface', 'Superfície (cartões)'],
        'background_elevated' => ['--bg-elevated', 'Superfície elevada'],
        'text_primary' => ['--text-primary', 'Texto principal'],
        'text_secondary' => ['--text-secondary', 'Texto secundário'],
        'text_muted' => ['--text-muted', 'Texto discreto'],
        'border_default' => ['--border-default', 'Borda'],
        'action_primary' => ['--action-primary', 'Botão principal'],
        'action_primary_text' => ['--action-primary-text', 'Texto do botão principal'],
        'success' => ['--status-success', 'Sucesso'],
        'warning' => ['--status-warning', 'Atenção'],
        'danger' => ['--status-danger', 'Erro'],
        'info' => ['--status-info', 'Informação'],
    ];

    public const string DEFAULT_PRESET = 'azul';

    private const array LIGHT_BASE = [
        'background_page' => '#F4F6F9', 'background_surface' => '#FFFFFF', 'background_elevated' => '#EEF1F5',
        'text_primary' => '#111827', 'text_secondary' => '#4B5563', 'text_muted' => '#6B7280', 'border_default' => '#DDE3EA',
        'action_primary_text' => '#FFFFFF', 'brand_secondary' => '#4B5563',
        'success' => '#047857', 'warning' => '#B45309', 'danger' => '#DC2626', 'info' => '#2563EB',
    ];

    private const array DARK_BASE = [
        'background_page' => '#0B1220', 'background_surface' => '#111A2B', 'background_elevated' => '#1A2539',
        'text_primary' => '#E6EDF6', 'text_secondary' => '#B4C0D0', 'text_muted' => '#8A97AA', 'border_default' => '#27344B',
        'action_primary_text' => '#0B1220', 'brand_secondary' => '#B4C0D0',
        'success' => '#34D399', 'warning' => '#FBBF24', 'danger' => '#F87171', 'info' => '#60A5FA',
    ];

    /** chave => [rótulo, [primária, destaque] do claro, [primária, destaque] do escuro] */
    private const array PALETTES = [
        'azul' => ['Azul', ['#1F5FAE', '#0E7490'], ['#60A5FA', '#22D3EE']],
        'grafite' => ['Grafite', ['#334155', '#B45309'], ['#94A3B8', '#FBBF24']],
        'verde' => ['Verde', ['#15803D', '#0E7490'], ['#4ADE80', '#2DD4BF']],
        'petroleo' => ['Petróleo', ['#0F766E', '#B45309'], ['#2DD4BF', '#FBBF24']],
        'indigo' => ['Índigo', ['#4338CA', '#0E7490'], ['#818CF8', '#22D3EE']],
        'roxo' => ['Roxo', ['#6D28D9', '#BE185D'], ['#A78BFA', '#F472B6']],
        'rosa' => ['Rosa', ['#BE185D', '#6D28D9'], ['#F472B6', '#C4B5FD']],
        'vinho' => ['Vinho', ['#9F1239', '#B45309'], ['#FB7185', '#FBBF24']],
        'terracota' => ['Terracota', ['#B4532A', '#4B5563'], ['#FB923C', '#CBD5E1']],
        'cafe' => ['Café', ['#92400E', '#15803D'], ['#FBBF24', '#4ADE80']],
    ];

    /**
     * Os temas prontos, com o claro e o escuro completos.
     *
     * @return array<string, array{label: string, tokens: array<string, string>, dark_tokens: array<string, string>}>
     */
    public static function presets(): array
    {
        $presets = [];
        foreach (self::PALETTES as $key => [$label, [$primary, $accent], [$darkPrimary, $darkAccent]]) {
            $presets[$key] = [
                'label' => $label,
                'tokens' => self::ordered([...self::LIGHT_BASE, 'brand_primary' => $primary, 'brand_accent' => $accent, 'action_primary' => $primary]),
                'dark_tokens' => self::ordered([...self::DARK_BASE, 'brand_primary' => $darkPrimary, 'brand_accent' => $darkAccent, 'action_primary' => $darkPrimary]),
            ];
        }

        return $presets;
    }

    /** @return array<string, string> */
    public static function defaults(): array
    {
        return self::presets()[self::DEFAULT_PRESET]['tokens'];
    }

    /** @return array<string, string> */
    public static function darkDefaults(): array
    {
        return self::presets()[self::DEFAULT_PRESET]['dark_tokens'];
    }

    public static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1;
    }

    /**
     * @param  array<string, string>  $colors
     * @return array<string, string>
     */
    private static function ordered(array $colors): array
    {
        return array_map(static fn (string $key) => $colors[$key], array_combine(array_keys(self::TOKENS), array_keys(self::TOKENS)));
    }
}
