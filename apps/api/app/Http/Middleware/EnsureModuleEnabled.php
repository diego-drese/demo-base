<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Modules\ModuleSwitch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * As rotas de um módulo desligado respondem 404, como se não existissem (ADR-037). O ModulesServiceProvider põe
 * `module:<Nome>` em todas as rotas do arquivo do módulo; uma rota de outro lugar pode usar também.
 */
final class EnsureModuleEnabled
{
    public function __construct(private readonly ModuleSwitch $modules) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless($this->modules->enabled($module), 404);

        return $next($request);
    }
}
