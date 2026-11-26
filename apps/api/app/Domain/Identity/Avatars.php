<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use DomainException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Foto da pessoa (ADR-005): o servidor confere o tipo, recorta em quadrado pelo centro e guarda dois tamanhos em webp
 * (64 e 256 px). O original não é guardado. Disco configurável (AVATARS_DISK): local no dev, S3 em produção.
 */
final class Avatars
{
    public const array SIZES = [64, 256];

    private const array TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    public function store(Account $user, UploadedFile $file): void
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ! in_array($info[2], self::TYPES, true)) {
            throw new DomainException('A foto precisa ser JPG, PNG ou WEBP.');
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new DomainException('Não foi possível ler esta foto. Tente outra.');
        }

        $side = min(imagesx($source), imagesy($source));
        $x = intdiv(imagesx($source) - $side, 2);
        $y = intdiv(imagesy($source) - $side, 2);

        foreach (self::SIZES as $size) {
            $square = imagecreatetruecolor($size, $size);
            imagecopyresampled($square, $source, 0, 0, $x, $y, $size, $size, $side, $side);
            ob_start();
            imagewebp($square, null, 85);
            $this->disk()->put($this->path($user, $size), (string) ob_get_clean());
            imagedestroy($square);
        }
        imagedestroy($source);

        $user->forceFill(['avatar_updated_at' => now()])->save();
    }

    public function remove(Account $user): void
    {
        foreach (self::SIZES as $size) {
            $this->disk()->delete($this->path($user, $size));
        }
        $user->forceFill(['avatar_updated_at' => null])->save();
    }

    public function path(Account $user, int $size): string
    {
        // A equipe fica em avatars/{id}; os outros tipos, numa pasta com o tipo (avatars/portal_user/{id}).
        $folder = $user->accountType() === 'user' ? 'avatars' : 'avatars/'.$user->accountType();

        return "{$folder}/{$user->getAuthIdentifier()}/{$size}.webp";
    }

    public function disk(): Filesystem
    {
        return Storage::disk((string) config('identity.avatars_disk'));
    }
}
