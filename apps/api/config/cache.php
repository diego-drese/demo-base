<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/*
 * Cache SEMPRE no Redis (ADR-035): nunca em arquivo nem no banco. Não há outra opção aqui de propósito; o
 * AppServiceProvider recusa subir com outro store (só os testes usam o "array", em memória).
 *
 * O Redis tem dois bancos: o 0 (`default`) com sessões e filas, e o 1 (`cache`) com este cache, as travas e os
 * limites de tentativas. O cache da aplicação (o que se lê muito e muda pouco) está em grupos: config/app_cache.php e
 * App\Support\Cache\AppCache. O super administrador limpa em Plataforma → Cache.
 */
return [

    'default' => env('CACHE_STORE', 'redis'),

    'stores' => [

        // Só para os testes (phpunit.xml): some no fim de cada teste.
        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
            'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'default'),
        ],

    ],

    'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-cache-'),

    // Só o que o Pulse guarda no cache (listas de linhas e datas, ADR-024). O resto continua barrado: um objeto de outra
    // classe volta como "incompleto". O AppCache guarda só arrays e textos. Precisou guardar outra classe no cache?
    // Acrescente aqui, com o motivo.
    'serializable_classes' => [
        Collection::class,
        stdClass::class,
        Carbon\Carbon::class,
        CarbonImmutable::class,
        Illuminate\Support\Carbon::class,
    ],

];
