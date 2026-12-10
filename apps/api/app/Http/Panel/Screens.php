<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Http\Options\OptionSource;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Database\Eloquent\Model;

/**
 * As telas (Resources) e as fontes de opções registradas em config/screens.php, achadas pela chave da URL. A de um
 * módulo desligado (ADR-037) não é achada: a API responde 404 como se não existisse.
 */
final class Screens
{
    /**
     * @return resource<Model>|null
     */
    public static function resource(string $key): ?Resource
    {
        foreach (config('screens.resources', []) as $class) {
            if ($class::key() === $key) {
                $module = $class::module();

                return $module === null || app(ModuleSwitch::class)->enabled($module) ? app($class) : null;
            }
        }

        return null;
    }

    /**
     * @return OptionSource<Model>|null
     */
    public static function options(string $key): ?OptionSource
    {
        foreach (config('screens.options', []) as $class) {
            if ($class::key() === $key) {
                $source = app($class);
                $module = $source->module();

                return $module === null || app(ModuleSwitch::class)->enabled($module) ? $source : null;
            }
        }

        return null;
    }
}
