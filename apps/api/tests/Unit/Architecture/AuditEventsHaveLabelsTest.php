<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Todo evento gravado na auditoria com `record('area.evento')` tem o seu texto em config/audit.php. Sem ele a tela de
 * auditoria mostra a chave crua ("system: appearance_saved") para quem usa o sistema.
 */
class AuditEventsHaveLabelsTest extends TestCase
{
    public function test_every_recorded_event_has_a_label(): void
    {
        $api = dirname(__DIR__, 3);
        $config = (string) file_get_contents($api.'/config/audit.php');
        $missing = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($api.'/app')) as $file) {
            if (! str_ends_with($file->getPathname(), '.php')) {
                continue;
            }
            preg_match_all("/->record\\('([a-z_]+\\.[a-z_]+)'/", (string) file_get_contents($file->getPathname()), $found);
            foreach ($found[1] as $event) {
                if (! str_contains($config, "'".$event."' =>")) {
                    $missing[$event] = str_replace($api.'/', '', $file->getPathname());
                }
            }
        }

        $this->assertSame([], $missing, 'Evento de auditoria sem texto em config/audit.php (events).');
    }
}
