<?php

declare(strict_types=1);

namespace Tests\Fixtures\Panel;

use App\Domain\Identity\Models\User;
use App\Http\Options\OptionSource;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Fonte de teste para o select2: pessoas, dependente do domínio do e-mail (como cidades dependem de estados).
 *
 * @extends OptionSource<User>
 */
final class PeopleOptions extends OptionSource
{
    public static function key(): string
    {
        return 'people';
    }

    public function params(): array
    {
        return ['domains'];
    }

    public function query(User $user, array $params): Builder
    {
        $query = User::query();
        if (($params['domains'] ?? []) !== []) {
            $query->where(function (Builder $inner) use ($params): void {
                foreach ($params['domains'] as $domain) {
                    $inner->orWhere('email', 'like', '%@'.$domain);
                }
            });
        }

        return $query;
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where('name', 'like', '%'.$term.'%');
    }

    public function order(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    public function option(Model $record): array
    {
        return ['value' => $record->getKey(), 'label' => $record->name, 'hint' => $record->email];
    }
}
