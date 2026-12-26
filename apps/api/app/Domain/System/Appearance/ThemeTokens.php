<?php

declare(strict_types=1);

namespace App\Domain\System\Appearance;

/**
 * As cores da identidade visual (ADR-028; base: rodaro e seadv2): cada uma com a variável CSS do packages/brand, o
 * rótulo da tela e o padrão. Valor sempre #RRGGBB: CSS livre nunca chega à página.
 *
 * Os temas prontos (PRESETS) vêm com o claro e o escuro, e cada um é uma família de cor inteira: o fundo, os cartões,
 * as bordas e os textos puxam para a cor do tema, e o destaque é da mesma família do botão. Nada de cor solta sobre
 * um fundo que serve para todos. Os status (sucesso, atenção, erro, informação) são comuns, com exceções por tema.
 * O padrão é o Ouro: preto quente com ouro no escuro, creme com grafite no claro.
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

    public const string DEFAULT_PRESET = 'ouro';

    /** Os status do claro e do escuro, comuns a todos os temas (um tema pode trocar algum). */
    private const array LIGHT_STATUS = ['success' => '#0F7B4F', 'warning' => '#B45309', 'danger' => '#C92A2A', 'info' => '#2563EB'];

    private const array DARK_STATUS = ['success' => '#3FCF8E', 'warning' => '#F5B544', 'danger' => '#F2777A', 'info' => '#7FB2F0'];

    /** A ordem das cores em cada linha de PALETTES. A 11ª, opcional, é a cor da marca quando ela não é a do botão. */
    private const array PALETTE_ORDER = [
        'background_page', 'background_surface', 'background_elevated', 'border_default',
        'text_primary', 'text_secondary', 'text_muted', 'action_primary', 'brand_accent', 'action_primary_text',
    ];

    /** chave => [rótulo, as cores do claro, as cores do escuro, status que o tema troca no claro, idem no escuro] */
    private const array PALETTES = [
        'ouro' => ['Ouro',
            '#F5F2EB #FFFFFF #EEEAE0 #E0DACD #1A1916 #57534A #6F6A60 #1A1916 #A16207 #FFFFFF #8A5A00',
            '#0A0A09 #131311 #1C1B18 #2B2925 #F1EDE5 #B8B4AB #85817A #F6B824 #FFD955 #0A0A09', ['warning' => '#C2410C', 'info' => '#2F6690'], ['warning' => '#FB923C', 'info' => '#8FB4D9']],
        'azul' => ['Azul',
            '#F3F6FB #FFFFFF #E8EEF7 #D5DEEC #0E1726 #44516A #66728A #1B4FBF #3B6FD9 #FFFFFF',
            '#070B14 #0E1422 #161E30 #232D44 #E8EEF8 #AEB9CC #7C879B #6EA8FF #A9CBFF #06101F'],
        'grafite' => ['Grafite',
            '#F4F5F6 #FFFFFF #E9EBEE #D8DCE1 #111418 #4A515B #6B727D #16191D #5B6572 #FFFFFF',
            '#0B0C0E #131518 #1B1E22 #2A2E34 #ECEEF1 #B3B8C0 #7F858E #E4E7EC #9AA4B2 #0B0C0E', ['info' => '#3D5A80'], ['info' => '#9DB7D5']],
        'verde' => ['Verde',
            '#F2F7F4 #FFFFFF #E6EFEA #D2E0D8 #0C1A13 #44584D #65786D #0F6B47 #17895C #FFFFFF',
            '#060D0A #0C1612 #13201A #20332A #E6F2EC #A9BDB3 #768A80 #3DD68C #8BEBBD #04130C'],
        'petroleo' => ['Petróleo',
            '#F1F7F7 #FFFFFF #E4EEEF #CFDFE1 #0A1A1C #425659 #637679 #0E6670 #15848F #FFFFFF',
            '#061012 #0B191C #122428 #1E373C #E4F1F2 #A6BBBD #73888B #3CC8D2 #8FE3E9 #031315'],
        'indigo' => ['Índigo',
            '#F4F4FB #FFFFFF #E9EAF7 #D7D8EE #11122B #484A6B #696B8C #3F43C8 #5C60E0 #FFFFFF',
            '#0A0A16 #111126 #191A35 #28294C #EBEBFA #B2B3CF #7F809E #8E93FF #BDC0FF #0A0A1F'],
        'roxo' => ['Roxo',
            '#F6F3FB #FFFFFF #ECE7F6 #DCD4EC #170F28 #514669 #72678A #6B3FC4 #8659DC #FFFFFF',
            '#0D0914 #151022 #1E1730 #2F2547 #EFEAF8 #B9B0CC #857C9A #B48CFF #D4BDFF #120A22'],
        'rosa' => ['Rosa',
            '#FBF3F6 #FFFFFF #F5E7EC #EAD3DC #260E18 #694654 #8A6775 #B4326A #CC4B82 #FFFFFF',
            '#120A0E #1C1116 #271920 #3B2631 #F8EBF0 #CDB3BE #9A7F8B #F28DB2 #F9BCD2 #1F0A13'],
        'vinho' => ['Vinho',
            '#FAF3F3 #FFFFFF #F3E6E7 #E6D2D4 #240C10 #66454A #87666B #8E1F33 #B03A4E #FFFFFF',
            '#110809 #1B0F11 #26171A #3B2428 #F7EAEB #CBB2B5 #987E82 #E0707F #F0A5AE #1E080C'],
        'terracota' => ['Terracota',
            '#FAF4F0 #FFFFFF #F3E8E1 #E6D6CB #24130B #664D40 #876E61 #A8481F #C2613A #FFFFFF',
            '#100B08 #1A120E #251A15 #3A2A22 #F6EDE7 #C9B8AD #96857A #F08A5D #F7B696 #1C0D06'],
        'cafe' => ['Café',
            '#F7F3EF #FFFFFF #EFE8E1 #E0D5CA #1F1610 #5F5045 #807165 #6B4423 #8C6239 #FFFFFF',
            '#0E0B09 #17120F #211A16 #352A24 #F3ECE6 #C4B7AC #918479 #C9A27A #E2C6A6 #17100A'],
    ];

    /**
     * Os temas prontos, com o claro e o escuro completos.
     *
     * @return array<string, array{label: string, tokens: array<string, string>, dark_tokens: array<string, string>}>
     */
    public static function presets(): array
    {
        $presets = [];
        foreach (self::PALETTES as $key => $palette) {
            $presets[$key] = [
                'label' => $palette[0],
                'tokens' => self::side($palette[1], [...self::LIGHT_STATUS, ...($palette[3] ?? [])]),
                'dark_tokens' => self::side($palette[2], [...self::DARK_STATUS, ...($palette[4] ?? [])]),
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

    /**
     * Uma linha de PALETTES vira o tema completo: a marca é a cor do botão (salvo a 11ª cor) e a secundária é o texto
     * secundário.
     *
     * @param  array<string, string>  $status
     * @return array<string, string>
     */
    private static function side(string $line, array $status): array
    {
        $values = explode(' ', $line);
        $colors = array_combine(self::PALETTE_ORDER, array_slice($values, 0, count(self::PALETTE_ORDER)));

        return self::ordered([
            ...$colors,
            'brand_primary' => $values[count(self::PALETTE_ORDER)] ?? $colors['action_primary'],
            'brand_secondary' => $colors['text_secondary'],
            ...$status,
        ]);
    }
}
