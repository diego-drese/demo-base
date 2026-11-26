<?php

declare(strict_types=1);

namespace App\Domain\System\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A linha única da aparência (ADR-028). Leia pelo serviço `Appearance`, nunca direto.
 *
 * @property string $product_name
 * @property ?string $preset
 * @property array<string, string> $colors
 * @property array<string, string> $dark_colors
 * @property ?string $logo_path
 * @property ?string $icon_path
 */
final class AppearanceSetting extends Model
{
    protected $table = 'appearance';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['colors' => 'array', 'dark_colors' => 'array'];
    }
}
