<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * Gera as chaves do Web Push (ADR-029). Uma vez por instalação: cole no .env da API. Trocar as chaves desliga o push dos
 * aparelhos já inscritos (cada um liga de novo em "Meu perfil").
 */
#[Signature('notifications:vapid')]
#[Description('Gera as chaves VAPID do push (cole no .env)')]
final class VapidKeysCommand extends Command
{
    public function handle(): int
    {
        $keys = VAPID::createVapidKeys();
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->comment('Cole as duas linhas no apps/api/.env e reinicie (make up). A chave privada não vai para o Git.');

        return self::SUCCESS;
    }
}
