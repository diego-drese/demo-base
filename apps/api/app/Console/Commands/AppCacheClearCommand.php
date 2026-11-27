<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Cache\AppCache;
use Illuminate\Console\Command;

/** Limpa o cache da aplicação (ADR-035), um grupo ou todos. O mesmo da tela Plataforma → Cache, para o deploy e o dev. */
final class AppCacheClearCommand extends Command
{
    protected $signature = 'app-cache:clear {group? : Um grupo de config/app_cache.php (sem: todos)}';

    protected $description = 'Limpa o cache da aplicação (um grupo ou todos), sem mexer em sessões e filas';

    public function handle(): int
    {
        $group = $this->argument('group');
        if (is_string($group) && ! array_key_exists($group, AppCache::groups())) {
            $this->error('Grupo desconhecido. Os grupos: '.implode(', ', array_keys(AppCache::groups())).'.');

            return self::FAILURE;
        }
        is_string($group) ? AppCache::forget($group) : AppCache::forgetAll();
        $this->info(is_string($group) ? "Cache limpo: {$group}." : 'Cache limpo: todos os grupos.');

        return self::SUCCESS;
    }
}
