<?php

declare(strict_types=1);

namespace App\Http\Panel;

use App\Http\Options\OptionSource;
use Illuminate\Database\Eloquent\Model;

/**
 * As telas (Resources) e as fontes de opções registradas em config/screens.php, achadas pela chave da URL.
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
                return app($class);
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
                return app($class);
            }
        }

        return null;
    }
}
