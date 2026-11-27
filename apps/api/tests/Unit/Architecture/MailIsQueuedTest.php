<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * E-mail sempre pela fila, nunca dentro da requisição (padrão do seadv2). Controllers e ações não podem
 * chamar ->send() de e-mail; os e-mails de acesso implementam ShouldQueue. Só os workers (jobs e o canal de e-mail das
 * notificações, que precisa do resultado para registrar a entrega) enviam na hora.
 */
class MailIsQueuedTest extends TestCase
{
    /** O worker das notificações já roda fora da requisição (fila ou agendador): manda o e-mail direto (ADR-029). */
    private const array WORKERS = ['Domain/Notifications/Actions/DispatchDeliveries.php'];

    public function test_requests_never_send_mail_synchronously(): void
    {
        $app = dirname(__DIR__, 3).'/app';
        $offenders = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($app)) as $file) {
            $path = str_replace($app.'/', '', $file->getPathname());
            if (! str_ends_with($path, '.php') || in_array($path, self::WORKERS, true) || str_contains($path, '/Jobs/')) {
                continue;
            }
            $code = (string) file_get_contents($file->getPathname());
            if (preg_match('/Mail::[^;]*->send\(|Mail::send\(/s', $code) === 1) {
                $offenders[] = $path;
            }
        }

        $this->assertSame([], $offenders, 'Use Mail::...->queue(): '.implode(', ', $offenders));
    }

    public function test_every_mailable_outside_the_notification_worker_is_queued(): void
    {
        foreach (glob(dirname(__DIR__, 3).'/app/Domain/*/Mail/*.php') ?: [] as $file) {
            if (str_ends_with($file, 'NotificationMail.php')) {
                continue;
            }
            $this->assertStringContainsString('implements ShouldQueue', (string) file_get_contents($file), basename($file).' precisa implementar ShouldQueue.');
        }
    }
}
