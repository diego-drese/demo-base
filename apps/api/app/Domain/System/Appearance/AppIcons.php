<?php

declare(strict_types=1);

namespace App\Domain\System\Appearance;

use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * Os ícones do app instalado (ADR-034): PNG de 192 e 512 px, o do iPhone (180 px, sem transparência) e o "maskable"
 * (512 px, com margem, para o Android recortar em círculo ou gota). Saem do ícone de Administração → Aparência; sem
 * ícone enviado, um ícone padrão nas cores da marca.
 *
 * São gerados UMA vez por versão da aparência e guardados (`brand/app-icons/<versão>-<tipo>.png`); trocou a aparência,
 * a versão muda, os novos são gerados e os velhos apagados. PNG comprimido no máximo: poucos KB cada.
 */
final class AppIcons
{
    /** tipo => [lado em px, fundo opaco, área útil (o resto é margem)] */
    public const array VARIANTS = [
        '192' => [192, false, 1.0],
        '512' => [512, false, 1.0],
        'apple-180' => [180, true, 0.86],
        'maskable-512' => [512, true, 0.72],
    ];

    private const string DIR = 'brand/app-icons';

    public function __construct(private readonly Appearance $appearance, private readonly BrandFiles $files) {}

    /** O caminho no disco do ícone pronto (gera se ainda não existe nesta versão). */
    public function path(string $variant): string
    {
        [$side, $opaque, $area] = self::VARIANTS[$variant] ?? throw new \InvalidArgumentException("Ícone desconhecido: {$variant}");
        $brand = $this->appearance->current();
        $path = self::DIR.'/'.$brand['version'].'-'.$variant.'.png';
        $disk = Storage::disk(BrandFiles::DISK);
        if ($disk->exists($path)) {
            return $path;
        }

        // Outra versão: os ícones velhos saem.
        foreach ($disk->files(self::DIR) as $old) {
            if (! str_starts_with(basename($old), $brand['version'].'-')) {
                $disk->delete($old);
            }
        }
        $disk->put($path, $this->render($side, $opaque, $area, $brand['colors']));

        return $path;
    }

    /** @param  array<string, string>  $colors */
    private function render(int $side, bool $opaque, float $area, array $colors): string
    {
        [$source, $uploaded] = $this->source($colors);
        // Fundo do iPhone e do maskable (o aparelho recorta): o ícone padrão fica na cor da marca de ponta a ponta; o
        // enviado, sobre o fundo das superfícies.
        $background = $uploaded ? ($colors['background_surface'] ?? '#FFFFFF') : ($colors['brand_primary'] ?? '#1F5FAE');
        $canvas = imagecreatetruecolor($side, $side);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, $opaque ? self::color($canvas, $background) : imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagealphablending($canvas, true);

        $inner = (int) round($side * $area);
        $scale = $inner / max(imagesx($source), imagesy($source));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        imagecopyresampled($canvas, $source, intdiv($side - $width, 2), intdiv($side - $height, 2), 0, 0, $width, $height, imagesx($source), imagesy($source));
        imagedestroy($source);

        ob_start();
        imagepng($canvas, null, 9);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);

        return $bytes;
    }

    /**
     * @param  array<string, string>  $colors
     * @return array{GdImage, bool} a imagem e se é o ícone enviado
     */
    private function source(array $colors): array
    {
        $path = $this->files->path('icon');
        $disk = Storage::disk(BrandFiles::DISK);
        if ($path !== null && $disk->exists($path)) {
            $image = @imagecreatefromstring((string) $disk->get($path));
            if ($image !== false) {
                return [$image, true];
            }
        }

        return [self::defaultIcon($colors['brand_primary'] ?? '#1F5FAE'), false];
    }

    /**
     * O ícone padrão da casca (o mesmo desenho do favicon.svg: um "D" branco num quadrado arredondado), na cor da marca.
     * Desenhado em 1024 px e reduzido, para as bordas saírem suaves.
     */
    private static function defaultIcon(string $hex): GdImage
    {
        $size = 1024;
        $u = $size / 32; // o favicon tem 32 unidades
        $image = imagecreatetruecolor($size, $size);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        $brand = self::color($image, $hex);
        $white = imagecolorallocate($image, 255, 255, 255);

        // Quadrado com cantos de 8 unidades.
        $r = (int) (8 * $u);
        imagefilledrectangle($image, $r, 0, $size - $r - 1, $size - 1, $brand);
        imagefilledrectangle($image, 0, $r, $size - 1, $size - $r - 1, $brand);
        foreach ([[$r, $r], [$size - $r - 1, $r], [$r, $size - $r - 1], [$size - $r - 1, $size - $r - 1]] as [$x, $y]) {
            imagefilledellipse($image, $x, $y, 2 * $r, 2 * $r, $brand);
        }

        // O "D": o contorno de 3 unidades, de (9,9) a (16,23) com meia-volta de raio 7 até 23.
        $d = static function (float $grow, int $color) use ($image, $u): void {
            imagefilledrectangle($image, (int) ((9 - $grow) * $u), (int) ((9 - $grow) * $u), (int) (16 * $u), (int) ((23 + $grow) * $u), $color);
            imagefilledellipse($image, (int) (16 * $u), (int) (16 * $u), (int) (2 * (7 + $grow) * $u), (int) (2 * (7 + $grow) * $u), $color);
        };
        $d(1.5, $white);
        $d(-1.5, $brand);

        return $image;
    }

    private static function color(GdImage $image, string $hex): int
    {
        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x') ?? [0, 0, 0];

        return (int) imagecolorallocate($image, (int) $r, (int) $g, (int) $b);
    }
}
