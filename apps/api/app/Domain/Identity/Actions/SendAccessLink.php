<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Account;
use App\Domain\Identity\Accounts;
use App\Domain\Identity\LoginLinks;
use App\Domain\Identity\Mail\AccessLinkMail;
use App\Domain\Identity\Models\LoginLink;
use App\Domain\System\Ports\Branding;
use Illuminate\Support\Facades\Mail;

/**
 * "Esqueci a senha" e "entrar sem senha" (e o primeiro acesso): manda o link de uso único por e-mail, pela fila.
 * E-mail que não existe ou pessoa inativa: não manda nada, e quem pediu recebe a mesma resposta (não revela quem existe).
 */
final class SendAccessLink
{
    public function __construct(private readonly LoginLinks $links) {}

    /** @return string|null o endereço do link (null se não mandou) */
    public function __invoke(string $email, ?int $minutes = null, string $type = 'user'): ?string
    {
        $user = Accounts::query($type)->where('email', mb_strtolower(trim($email)))->first();
        if (! $user instanceof Account || ! $user->active) {
            return null;
        }

        return $this->send($user, $minutes ?? (int) config('identity.access_link_minutes'));
    }

    public function send(Account $user, int $minutes): string
    {
        [$token] = $this->links->issue($user, LoginLink::ACCESS, $minutes);
        $url = $user->appUrl().'/acesso/'.$token;

        Mail::to($user->email)->queue(new AccessLinkMail($user->name, $url, app(Branding::class)->name(), ! $user->hasPassword(), $minutes));

        return $url;
    }
}
