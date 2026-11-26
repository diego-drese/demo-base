<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Identity\Actions\CreateSuperadmin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** `make superadmin NAME="..." EMAIL=...` (ADR-019): cria o super administrador e manda o link de primeiro acesso. */
#[Signature('users:create-superadmin {email : E-mail da pessoa} {--name= : Nome (padrão: a parte antes do @)}')]
#[Description('Cria (ou promove) um super administrador e manda o link de primeiro acesso (senha + MFA obrigatório)')]
final class CreateSuperadminCommand extends Command
{
    public function handle(CreateSuperadmin $create): int
    {
        $email = (string) $this->argument('email');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error("E-mail inválido: {$email}");

            return self::FAILURE;
        }

        [$user, $url] = $create($email, $this->option('name') ?: null);

        $this->info("Super administrador: {$user->name} <{$user->email}>.");
        $this->line('O link de primeiro acesso foi para o e-mail (vale 24 horas, uma vez só). No primeiro acesso a pessoa escolhe a senha e configura o MFA:');
        $this->line($url);

        return self::SUCCESS;
    }
}
