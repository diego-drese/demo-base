<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Identity\Actions\CreateFirstAdmin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** `make admin-create EMAIL=...`: o primeiro Administrador, com o link de primeiro acesso por e-mail e na tela. */
#[Signature('users:create-admin {email : E-mail da pessoa} {--name= : Nome (padrão: a parte antes do @)}')]
#[Description('Cria (ou reativa) um Administrador e manda o link de primeiro acesso')]
final class CreateAdminCommand extends Command
{
    public function handle(CreateFirstAdmin $create): int
    {
        $email = (string) $this->argument('email');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error("E-mail inválido: {$email}");

            return self::FAILURE;
        }

        [$user, $url] = $create($email, $this->option('name') ?: null);

        $this->info("Administrador: {$user->name} <{$user->email}>.");
        $this->line('O link de primeiro acesso foi para o e-mail. Ele vale 24 horas e só pode ser usado uma vez:');
        $this->line($url);

        return self::SUCCESS;
    }
}
