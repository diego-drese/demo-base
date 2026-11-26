<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditLogger;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use DomainException;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Verificação em duas etapas por código do aplicativo autenticador (TOTP; base: seadv2). Obrigatória para o super
 * administrador (ADR-019) e para quem tem um perfil que "exige MFA"; opcional para os outros. O segredo fica cifrado e
 * os 8 códigos de recuperação, só o hash (cada um vale uma vez).
 */
final class Mfa
{
    public const string SESSION_PASSED = 'mfa_passed_at';

    public function __construct(private readonly Google2FA $totp, private readonly AuditLogger $audit) {}

    public function required(User $user): bool
    {
        return $user->is_superadmin || $user->role?->requires_mfa === true;
    }

    public function enabled(User $user): bool
    {
        return $user->two_factor_confirmed_at !== null && ($user->two_factor_secret ?? '') !== '';
    }

    /** @return array{secret: string, otpauth_url: string, qr_svg: string} */
    public function start(User $user, string $issuer): array
    {
        $secret = $this->totp->generateSecretKey(32);
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();

        $url = $this->totp->getQRCodeUrl($issuer, $user->email, $secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($url);

        return ['secret' => $secret, 'otpauth_url' => $url, 'qr_svg' => 'data:image/svg+xml;base64,'.base64_encode($svg)];
    }

    /** @return list<string>|null os códigos de recuperação (mostrados uma vez só), ou null se o código não confere */
    public function confirm(User $user, string $code): ?array
    {
        if (($user->two_factor_secret ?? '') === '' || ! $this->totp->verifyKey((string) $user->two_factor_secret, self::digits($code), 1)) {
            return null;
        }

        $codes = array_map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)), range(1, 8));
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => array_map(fn ($one) => hash('sha256', $one), $codes)])->save();
        $this->audit->record('auth.mfa_enabled', $user);

        return $codes;
    }

    /** O código do aplicativo, ou um código de recuperação (que deixa de valer). */
    public function verify(User $user, string $code): bool
    {
        if (! $this->enabled($user)) {
            return false;
        }
        if ($this->totp->verifyKey((string) $user->two_factor_secret, self::digits($code), 1)) {
            return true;
        }

        $hashes = (array) ($user->two_factor_recovery_codes ?? []);
        $hash = hash('sha256', Str::upper(trim($code)));
        if (in_array($hash, $hashes, true)) {
            $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff($hashes, [$hash]))])->save();
            $this->audit->record('auth.mfa_recovery_used', $user, metadata: ['remaining' => count($hashes) - 1]);

            return true;
        }

        return false;
    }

    /** Desligar: só quem não é obrigado, e confirmando com um código válido. */
    public function disable(User $user, string $code): void
    {
        if ($this->required($user)) {
            throw new DomainException('Para você a verificação em duas etapas é obrigatória.');
        }
        if (! $this->verify($user, $code)) {
            throw new DomainException('Código incorreto.');
        }

        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        $this->audit->record('auth.mfa_disabled', $user);
    }

    /** Para o super administrador destravar alguém que perdeu o celular e os códigos (a pessoa configura de novo). */
    public function reset(User $user): void
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        $this->audit->record('auth.mfa_reset', $user);
    }

    private static function digits(string $code): string
    {
        return preg_replace('/\D/', '', $code) ?? '';
    }
}
