<?php

declare(strict_types=1);

namespace App\Domain\System;

use App\Domain\System\Appearance\Appearance;
use App\Domain\System\Listeners\AlertBackupProblem;
use App\Domain\System\Listeners\AlertFailedJob;
use App\Domain\System\Ports\Branding;
use App\Support\Menu\MenuEntry;
use App\Support\Modules\Module;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\View;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;

/** Módulo System: a instalação em si (nome, aparência, fuso, idioma) e a operação (saúde, backups). */
final class SystemModule extends Module
{
    public function name(): string
    {
        return 'System';
    }

    public function label(): string
    {
        return 'Sistema';
    }

    public function description(): string
    {
        return 'A instalação: aparência, saúde, backups, cache e esta tela.';
    }

    /** Sem ele o sistema não abre (ADR-037). */
    public function canBeDisabled(): bool
    {
        return false;
    }

    public function bindings(): array
    {
        return [Branding::class => Appearance::class];
    }

    public function listeners(): array
    {
        return [
            BackupHasFailed::class => [AlertBackupProblem::class],
            CleanupHasFailed::class => [AlertBackupProblem::class],
            UnhealthyBackupWasFound::class => [AlertBackupProblem::class],
            JobFailed::class => [AlertFailedJob::class],
        ];
    }

    /** As telas Vue do módulo (ADR-031): aparência no menu do sistema; saúde e backups na plataforma. */
    public function menu(): array
    {
        return [
            MenuEntry::make('/administracao/aparencia', 'Aparência', 'Administração', 'palette', 'system.panel', 40),
            MenuEntry::make('/plataforma/saude', 'Saúde do sistema', 'Operação', 'activity', 'system.panel', 10),
            MenuEntry::make('/plataforma/backups', 'Backups', 'Operação', 'database', 'system.panel', 20),
            MenuEntry::make('/plataforma/cache', 'Cache', 'Operação', 'layers', 'system.panel', 30),
            MenuEntry::make('/plataforma/modulos', 'Módulos', 'Operação', 'grid', 'system.panel', 40),
        ];
    }

    public function boot(): void
    {
        // Um só serviço de aparência por processo (o cache dele é que guarda os valores).
        app()->singletonIf(Appearance::class);

        // Os e-mails usam o nome e as cores do tema claro, lidos na hora de montar (a fila não guarda valor velho).
        View::composer('mail.*', static function ($view): void {
            $view->with('brand', app(Appearance::class)->current());
        });
    }
}
