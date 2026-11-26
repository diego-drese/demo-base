<?php

declare(strict_types=1);

namespace App\Domain\System\Appearance;

use App\Domain\Shared\Audit\AuditLogger;
use App\Domain\System\Models\AppearanceSetting;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A logo e o ícone da instalação (ADR-028; base: BrandFiles do rodaro). A imagem é conferida e redesenhada pelo GD (só
 * pixels: nada de SVG ou metadados), guardada fora do público e servida pela API.
 */
final class BrandFiles
{
    public const string DISK = 'local';

    /** tipo => [maior lado em px, rótulo] */
    public const array KINDS = ['logo' => [800, 'logo'], 'icon' => [256, 'ícone']];

    public function __construct(private readonly Appearance $appearance, private readonly AuditLogger $audit) {}

    public function store(string $kind, UploadedFile $file): void
    {
        [$side, $label] = self::KINDS[$kind] ?? throw new DomainException('Arquivo desconhecido.');
        $info = @getimagesize((string) $file->getRealPath());
        if ($info === false || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
            throw new DomainException("O {$label} precisa ser PNG, JPG ou WEBP.");
        }
        $source = @imagecreatefromstring((string) file_get_contents((string) $file->getRealPath()));
        if ($source === false) {
            throw new DomainException("Não foi possível ler o {$label}. Tente outro arquivo.");
        }

        $scale = min(1, $side / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        ob_start();
        imagewebp($canvas, null, 90);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($source);

        $path = 'brand/'.$kind.'-'.substr(hash('sha256', $bytes), 0, 12).'.webp';
        Storage::disk(self::DISK)->put($path, $bytes);
        $this->replace($kind, $path);
        $this->audit->record('system.brand_file_saved', metadata: ['file' => $label]);
    }

    public function remove(string $kind): void
    {
        [, $label] = self::KINDS[$kind] ?? throw new DomainException('Arquivo desconhecido.');
        $this->replace($kind, null);
        $this->audit->record('system.brand_file_removed', metadata: ['file' => $label]);
    }

    public function path(string $kind): ?string
    {
        return $this->appearance->current()[$kind.'_path'] ?? null;
    }

    private function replace(string $kind, ?string $path): void
    {
        $row = AppearanceSetting::query()->find(1);
        if ($row === null) {
            $current = $this->appearance->current();
            $row = new AppearanceSetting(['product_name' => $current['product_name'], 'preset' => $current['preset'], 'colors' => $current['colors'], 'dark_colors' => $current['dark_colors']]);
            $row->id = 1;
        }
        $old = $row->{$kind.'_path'};
        $row->{$kind.'_path'} = $path;
        $row->save();
        if (is_string($old) && $old !== $path) {
            Storage::disk(self::DISK)->delete($old);
        }
        $this->appearance->forget();
    }
}
