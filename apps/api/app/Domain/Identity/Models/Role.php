<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Shared\Audit\Audited;
use App\Support\Cache\AppCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Perfil: um nome e a lista das permissões que ele concede (ADR-010). O Administrador é perfil de sistema: pode tudo,
 * não se apaga e não perde permissões. A tela de perfis e o catálogo de permissões chegam no bloco 6.
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property bool $is_system
 * @property bool $requires_mfa
 * @property list<string> $permissions
 */
final class Role extends Model
{
    use Audited;

    public const string ADMINISTRATOR = 'administrador';

    protected $fillable = ['key', 'name', 'is_system', 'requires_mfa', 'permissions'];

    protected $attributes = ['permissions' => '[]', 'is_system' => false];

    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'requires_mfa' => 'boolean', 'permissions' => 'array'];
    }

    /**
     * O perfil pelo id, do cache (grupo "perfis", ADR-035): as permissões de um perfil só mudam quando alguém salva o
     * perfil, e salvar limpa o cache. Volta um Role montado dos atributos guardados (só para ler).
     */
    public static function cached(int $id): ?self
    {
        $attributes = AppCache::remember('perfis', "role:{$id}", static fn (): ?array => self::query()->find($id)?->getAttributes());

        return is_array($attributes) ? (new self)->newFromBuilder($attributes) : null;
    }

    /** Lista para os campos de escolha (Administrador primeiro), do cache. @return array<int, string> */
    public static function options(): array
    {
        return AppCache::remember('perfis', 'options', static fn (): array => self::query()->orderByDesc('is_system')->orderBy('name')->pluck('name', 'id')->all());
    }

    protected static function booted(): void
    {
        // Mudou um perfil: as permissões em cache e os menus (que dependem das permissões) saem.
        $flush = static function (): void {
            AppCache::forget('perfis');
            AppCache::forget('menu');
        };
        self::saved(static fn (self $role) => $role->wasRecentlyCreated || $role->wasChanged() ? $flush() : null);
        self::deleted($flush);
    }

    public static function administrator(): self
    {
        return self::query()->firstOrCreate(['key' => self::ADMINISTRATOR], ['name' => 'Administrador', 'is_system' => true, 'permissions' => []]);
    }

    public function isAdministrator(): bool
    {
        return $this->key === self::ADMINISTRATOR;
    }

    public function grants(string $permission): bool
    {
        return $this->isAdministrator() || in_array($permission, $this->permissions ?? [], true);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
