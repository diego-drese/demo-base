<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * O cache só desserializa as classes de config/cache.php (`serializable_classes`): o resto volta "incompleto". O Pulse
 * guarda listas de linhas e datas; sem elas na lista, a tela do Pulse quebrava ("incomplete object").
 */
final class CacheSerializationTest extends TestCase
{
    public function test_what_pulse_keeps_in_the_cache_comes_back_whole(): void
    {
        $value = [collect([(object) ['key' => 'x', 'count' => 3]]), 1.5, CarbonImmutable::now()];

        $back = unserialize(serialize($value), ['allowed_classes' => config('cache.serializable_classes')]);

        $this->assertInstanceOf(Collection::class, $back[0]);
        $this->assertSame(3, $back[0]->first()->count);
        $this->assertInstanceOf(CarbonImmutable::class, $back[2]);
    }

    public function test_any_other_class_stays_blocked(): void
    {
        $back = unserialize(serialize(new \ArrayObject([1])), ['allowed_classes' => config('cache.serializable_classes')]);

        $this->assertInstanceOf(\__PHP_Incomplete_Class::class, $back);
    }
}
