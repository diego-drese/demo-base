<?php

declare(strict_types=1);

namespace App\Domain\System;

use App\Domain\System\Ports\Branding;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Throwable;

/**
 * Saúde e informações da instalação, para o painel do super administrador (ADR-019/024). Cada verificação diz
 * ok / atenção / problema com uma frase para a pessoa; nenhuma derruba a tela se o serviço estiver fora.
 */
final class SystemStatus
{
    public const string OK = 'success';

    public const string WARNING = 'warning';

    public const string DANGER = 'danger';

    public function __construct(private readonly Backups $backups) {}

    /** @return list<array{key: string, label: string, status: string, detail: string}> */
    public function checks(): array
    {
        return [
            $this->check('database', 'Banco de dados', function (): array {
                $version = (string) (DB::selectOne('select version() as v')->v ?? '?');
                $size = (float) (DB::selectOne('select coalesce(sum(data_length + index_length), 0) / 1024 / 1024 as mb from information_schema.tables where table_schema = database()')->mb ?? 0);

                return [self::OK, "MySQL {$version}, ".number_format($size, 1, ',', '.').' MB'];
            }),
            $this->check('redis', 'Redis (cache, sessões, fila)', function (): array {
                Redis::connection()->ping();
                $memory = Redis::connection()->info('memory');
                $used = $memory['used_memory_human'] ?? ($memory['Memory']['used_memory_human'] ?? '?');

                return [self::OK, "Respondendo, {$used} em uso"];
            }),
            $this->check('queue', 'Fila (Horizon)', function (): array {
                $masters = app(MasterSupervisorRepository::class)->all();
                $beat = $this->age('heartbeat:worker');
                if ($masters === [] || $beat === null || $beat > 300) {
                    return [self::DANGER, 'Parada: e-mails e tarefas em segundo plano não estão saindo'];
                }
                $paused = collect($masters)->contains(fn ($master) => ($master->status ?? '') === 'paused');

                return $paused ? [self::WARNING, 'Pausada no Horizon'] : [self::OK, 'Rodando, último sinal há '.$this->ago($beat)];
            }),
            $this->check('failed_jobs', 'Tarefas com erro (24 h)', function (): array {
                $count = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();

                return $count === 0 ? [self::OK, 'Nenhuma'] : [self::WARNING, "{$count} com erro: veja em Horizon → Failed"];
            }),
            $this->check('scheduler', 'Agendador', function (): array {
                $beat = $this->age('heartbeat:scheduler');

                return $beat !== null && $beat <= 180
                    ? [self::OK, 'Rodando, último sinal há '.$this->ago($beat)]
                    : [self::DANGER, 'Parado: backup, limpezas e rotinas diárias não estão rodando'];
            }),
            $this->check('disk', 'Disco do servidor', function (): array {
                $free = (float) @disk_free_space(storage_path());
                $total = (float) @disk_total_space(storage_path());
                $percent = $total > 0 ? $free / $total * 100 : 0;
                $text = number_format($free / 1024 ** 3, 1, ',', '.').' GB livres ('.number_format($percent, 0).'%)';

                return [$percent < 5 ? self::DANGER : ($percent < 15 ? self::WARNING : self::OK), $text];
            }),
            $this->check('backup', 'Backup', function (): array {
                if (! config('backup.enabled')) {
                    return [self::WARNING, 'Desligado (BACKUP_ENABLED=false)'];
                }
                $newest = $this->backups->newest();
                if ($newest === null) {
                    return [self::DANGER, 'Nenhum backup ainda'];
                }
                $hours = (int) $newest->diffInHours(now());

                return [$hours > 26 ? self::DANGER : self::OK, 'Último há '.$this->ago((int) $newest->diffInSeconds(now()))];
            }),
        ];
    }

    /** @return list<array{label: string, value: string}> */
    public function info(): array
    {
        return [
            ['label' => 'Sistema', 'value' => app(Branding::class)->name()],
            ['label' => 'Ambiente', 'value' => (string) config('app.env').(config('app.debug') ? ' (modo debug ligado)' : '')],
            ['label' => 'Versão', 'value' => (string) (config('app.version') ?: 'não informada (APP_VERSION)')],
            ['label' => 'Endereço', 'value' => (string) config('app.frontend_url')],
            ['label' => 'PHP', 'value' => PHP_VERSION],
            ['label' => 'Laravel', 'value' => Application::VERSION],
            ['label' => 'Fuso e idioma', 'value' => 'banco e servidor em UTC; telas em '.config('app.display_timezone').' · '.config('app.locale')],
            ['label' => 'Cache / sessão / fila', 'value' => config('cache.default').' / '.config('session.driver').' / '.config('queue.default')],
            ['label' => 'E-mail', 'value' => (string) config('mail.default')],
            ['label' => 'Backup', 'value' => 'disco '.implode(', ', (array) config('backup.backup.destination.disks')).(config('backup.backup.password') ? ', zip com senha' : ', zip sem senha')],
            ['label' => 'Pessoas ativas', 'value' => (string) DB::table('users')->where('active', true)->count()],
        ];
    }

    /**
     * @param  callable(): array{0: string, 1: string}  $probe
     * @return array{key: string, label: string, status: string, detail: string}
     */
    private function check(string $key, string $label, callable $probe): array
    {
        try {
            [$status, $detail] = $probe();
        } catch (Throwable $e) {
            report($e);
            [$status, $detail] = [self::DANGER, 'Sem resposta: '.mb_substr($e->getMessage(), 0, 120)];
        }

        return ['key' => $key, 'label' => $label, 'status' => $status, 'detail' => $detail];
    }

    /** Segundos desde o último batimento gravado no cache, ou null. */
    private function age(string $key): ?int
    {
        $at = Cache::get($key);

        return is_numeric($at) ? max(0, time() - (int) $at) : null;
    }

    private function ago(int $seconds): string
    {
        return match (true) {
            $seconds < 60 => "{$seconds} s",
            $seconds < 3600 => intdiv($seconds, 60).' min',
            $seconds < 86400 => intdiv($seconds, 3600).' h',
            default => intdiv($seconds, 86400).' dia(s)',
        };
    }
}
