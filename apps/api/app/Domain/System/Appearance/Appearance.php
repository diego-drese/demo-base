<?php

declare(strict_types=1);

namespace App\Domain\System\Appearance;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\System\Models\AppearanceSetting;
use App\Domain\System\Ports\Branding;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Aparência da instalação (ADR-028; base: PanelTheme do rodaro): nome, cores do claro e do escuro, tema pronto, logo e
 * ícone. Guardada numa linha (`appearance`) e lida pelo cache, que se apaga ao salvar. Sem nada salvo, valem os
 * padrões (tema Azul e o APP_NAME).
 */
final class Appearance implements Branding
{
    public const string CACHE_KEY = 'appearance:current';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{product_name: string, preset: ?string, colors: array<string, string>, dark_colors: array<string, string>, logo_path: ?string, icon_path: ?string, version: string}
     */
    public function current(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => $this->load());
        } catch (Throwable) {
            // Sem banco ou sem cache (instalação, migration): os padrões.
            return $this->compose(null);
        }
    }

    public function name(): string
    {
        return $this->current()['product_name'];
    }

    public function colors(): array
    {
        return $this->current()['colors'];
    }

    /** As cores como CSS: o claro em :root, o escuro em data-theme="dark" e no automático do aparelho. */
    public function css(): string
    {
        $theme = $this->current();
        $light = self::declarations($theme['colors'], '  ');
        $dark = self::declarations($theme['dark_colors'], '  ');
        $darkNested = self::declarations($theme['dark_colors'], '    ');

        return ":root {\n  color-scheme: light;\n{$light}\n}\n"
            .":root[data-theme=\"dark\"] {\n  color-scheme: dark;\n{$dark}\n}\n"
            ."@media (prefers-color-scheme: dark) {\n  :root:not([data-theme=\"light\"]) {\n    color-scheme: dark;\n{$darkNested}\n  }\n}\n";
    }

    /**
     * @param  array<string, mixed>  $colors
     * @param  array<string, mixed>  $darkColors
     */
    public function save(string $productName, ?string $preset, array $colors, array $darkColors): void
    {
        $productName = trim($productName);
        if ($productName === '' || mb_strlen($productName) > 60) {
            throw new DomainException('Informe o nome do sistema (até 60 letras).');
        }
        if ($preset !== null && ! array_key_exists($preset, ThemeTokens::presets())) {
            $preset = null;
        }

        $before = $this->current();
        $after = [
            'product_name' => $productName,
            'preset' => $preset,
            'colors' => self::validated($colors, 'Tema claro'),
            'dark_colors' => self::validated($darkColors, 'Tema escuro'),
        ];
        AppearanceSetting::query()->updateOrCreate(['id' => 1], $after);
        $this->forget();

        $changed = array_keys(array_filter($after, static fn ($value, $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH));
        if ($changed !== []) {
            $this->audit->record('system.appearance_saved', metadata: [
                'changed' => $changed,
                'preset' => $preset,
                'name' => $productName,
            ]);
        }
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> */
    private function load(): array
    {
        return $this->compose(AppearanceSetting::query()->find(1));
    }

    /** @return array<string, mixed> */
    private function compose(?AppearanceSetting $row): array
    {
        $name = $row?->product_name ?: (string) config('app.name');
        $colors = self::merge(ThemeTokens::defaults(), $row?->colors ?? []);
        $dark = self::merge(ThemeTokens::darkDefaults(), $row?->dark_colors ?? []);

        return [
            'product_name' => $name,
            'preset' => $row === null ? ThemeTokens::DEFAULT_PRESET : $row->preset,
            'colors' => $colors,
            'dark_colors' => $dark,
            'logo_path' => $row?->logo_path,
            'icon_path' => $row?->icon_path,
            'version' => substr(md5($name.json_encode($colors).json_encode($dark).$row?->logo_path.$row?->icon_path), 0, 10),
        ];
    }

    /**
     * @param  array<string, string>  $defaults
     * @return array<string, string>
     */
    private static function merge(array $defaults, mixed $stored): array
    {
        $valid = array_filter((array) $stored, [ThemeTokens::class, 'isHex']);

        return array_map('strtoupper', array_intersect_key([...$defaults, ...$valid], ThemeTokens::TOKENS));
    }

    /**
     * @param  array<string, mixed>  $colors
     * @return array<string, string>
     */
    private static function validated(array $colors, string $theme): array
    {
        $clean = [];
        foreach (ThemeTokens::TOKENS as $key => [, $label]) {
            $value = $colors[$key] ?? null;
            if (! ThemeTokens::isHex($value)) {
                throw new DomainException("{$theme}: cor inválida em \"{$label}\" (use #RRGGBB).");
            }
            $clean[$key] = strtoupper((string) $value);
        }

        $failures = Contrast::failures($clean);
        if ($failures !== []) {
            $first = $failures[0];
            throw new DomainException(sprintf('%s: contraste baixo em "%s" (%.1f; o mínimo é %.1f).', $theme, $first['pair'], $first['ratio'], $first['minimum']));
        }

        return $clean;
    }

    /** @param array<string, string> $colors */
    private static function declarations(array $colors, string $indent): string
    {
        return implode("\n", array_map(static fn (string $key, string $hex) => $indent.ThemeTokens::TOKENS[$key][0].': '.$hex.';', array_keys($colors), $colors));
    }
}
