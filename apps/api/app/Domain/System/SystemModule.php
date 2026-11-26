<?php

declare(strict_types=1);

namespace App\Domain\System;

use App\Domain\System\Appearance\Appearance;
use App\Domain\System\Ports\Branding;
use App\Support\Modules\Module;
use Illuminate\Support\Facades\View;

/** Módulo System: a instalação em si (nome, aparência, fuso, idioma) e a operação (saúde, backups). */
final class SystemModule extends Module
{
    public function name(): string
    {
        return 'System';
    }

    public function bindings(): array
    {
        return [Branding::class => Appearance::class];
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
