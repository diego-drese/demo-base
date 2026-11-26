<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use App\Support\Architecture\ModuleBoundaryChecker;
use PHPUnit\Framework\TestCase;

class ModuleBoundaryTest extends TestCase
{
    public function test_the_application_modules_respect_the_boundaries(): void
    {
        $violations = (new ModuleBoundaryChecker)->check(__DIR__.'/../../../app/Domain');

        $this->assertSame([], $violations, "Fronteiras violadas:\n".implode("\n", $violations));
    }

    public function test_it_catches_a_module_using_internals_of_another_and_the_http_layer(): void
    {
        $violations = (new ModuleBoundaryChecker)->check(__DIR__.'/../../Fixtures/Architecture/Domain', 'Fixture\\Domain');

        $this->assertCount(4, $violations, implode("\n", $violations));
        $this->assertStringContainsString('Fixture\\Domain\\Beta\\Models\\BetaThing', $violations[0].$violations[1].$violations[2]);
        $this->assertStringContainsString('Fixture\\Domain\\Beta\\Models\\Secret', implode("\n", $violations));
        $this->assertStringContainsString('App\\Http\\Controllers\\Controller', implode("\n", $violations));
        // O manifesto do módulo pode citar a infraestrutura; um model, não.
        $this->assertStringContainsString('Beta/Models/UsesAdapter.php: o domínio não pode usar App\\Infrastructure', implode("\n", $violations));
        $this->assertStringNotContainsString('BetaModule.php', implode("\n", $violations));
        // Ports e Events de outro módulo são públicos: não contam como violação.
        $this->assertStringNotContainsString('BetaDirectory', implode("\n", $violations));
        $this->assertStringNotContainsString('BetaHappened', implode("\n", $violations));
    }
}
