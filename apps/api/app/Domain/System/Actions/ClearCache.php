<?php

declare(strict_types=1);

namespace App\Domain\System\Actions;

use App\Domain\Shared\Audit\AuditLogger;
use App\Support\Cache\AppCache;
use DomainException;

/**
 * Plataforma → Cache (ADR-035): o super administrador limpa um grupo do cache da aplicação, ou todos. Na próxima
 * leitura, o dado vem do banco de novo. Não mexe em sessões, filas, travas nem limites de tentativa. Fica na auditoria.
 */
final class ClearCache
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Sem grupo: todos. Devolve a mensagem para a pessoa. */
    public function __invoke(?string $group = null): string
    {
        $groups = AppCache::groups();
        if ($group !== null && ! array_key_exists($group, $groups)) {
            throw new DomainException('Grupo de cache desconhecido.');
        }

        if ($group === null) {
            AppCache::forgetAll();
        } else {
            AppCache::forget($group);
        }
        $label = $group === null ? 'todos' : $groups[$group]['label'];
        $this->audit->record('system.cache_cleared', metadata: ['group' => $label]);

        return $group === null ? 'Cache limpo: todos os grupos.' : "Cache limpo: {$label}.";
    }
}
