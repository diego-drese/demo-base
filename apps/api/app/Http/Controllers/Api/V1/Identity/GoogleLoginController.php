<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\LogInWithGoogle;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Entrar no portal com o Google (ADR-025). As duas rotas ficam em routes/web.php (com sessão de navegador), porque a
 * volta do Google é uma navegação, não uma chamada do app. Desligado: 404.
 */
final class GoogleLoginController
{
    public static function enabled(): bool
    {
        return (bool) config('services.google.enabled') && (string) config('services.google.client_id') !== '';
    }

    public function redirect(): SymfonyRedirect
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, LogInWithGoogle $logIn): RedirectResponse
    {
        abort_unless(self::enabled(), 404);
        $portal = rtrim((string) config('app.portal_url'), '/');

        try {
            $google = Socialite::driver('google')->user();
            $logIn((string) $google->getId(), $google->getEmail(), (bool) ($google->getRaw()['email_verified'] ?? $google->getRaw()['verified_email'] ?? false), $request);
        } catch (DomainException $refusal) {
            return redirect()->away($portal.'/entrar?erro='.rawurlencode($refusal->getMessage()));
        } catch (Throwable $e) {
            report($e);

            return redirect()->away($portal.'/entrar?erro='.rawurlencode('Não foi possível entrar com o Google. Tente de novo.'));
        }

        return redirect()->away($portal.'/');
    }
}
