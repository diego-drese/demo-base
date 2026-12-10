<?php

declare(strict_types=1);

namespace App\Http\Panel\Resources\Identity;

use App\Domain\Identity\Actions\CreateUser;
use App\Domain\Identity\Actions\UpdateUser;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Http\Controllers\Api\V1\Identity\AvatarController;
use App\Http\Panel\Field;
use App\Http\Panel\Filter;
use App\Http\Panel\Resource;
use App\Http\Panel\Resources\Identity\Actions\ResendAccess;
use App\Http\Panel\Resources\Identity\Actions\ResetMfa;
use App\Http\Panel\Resources\Identity\Actions\RevokeSessions;
use App\Http\Panel\Resources\Identity\Actions\SetActive;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Usuários: quem opera o sistema (oka6: Users). Nome, e-mail, foto, perfil, página inicial e ativo. Cadastrar manda o link
 * de primeiro acesso. Ninguém é apagado: desativa-se (o histórico continua ligado à pessoa).
 * As regras (e-mail único, não se desativar, sempre um Administrador) estão nas Actions de app/Domain/Identity.
 *
 * @extends resource<User>
 */
final class UsersScreen extends Resource
{
    public static function key(): string
    {
        return 'usuarios';
    }

    public static function path(): string
    {
        return '/administracao/usuarios';
    }

    public static function label(): string
    {
        return 'Usuários';
    }

    public static function icon(): string
    {
        return 'user';
    }

    public static function menuOrder(): int
    {
        return 10;
    }

    public static function group(): string
    {
        return 'Administração';
    }

    public function permission(): string
    {
        return 'users.view';
    }

    public function managePermission(): ?string
    {
        return 'users.manage';
    }

    public function query(User $user): Builder
    {
        return User::query();
    }

    public function with(): array
    {
        return ['role'];
    }

    public function columns(): array
    {
        return [
            'name' => ['Nome', 'strong'],
            'role' => 'Perfil',
            'status' => ['Situação', 'badge'],
            'last_login_at' => ['Último acesso', 'datetime'],
        ];
    }

    public function row(Model $record): array
    {
        return [
            'name' => ['text' => $record->name, 'sub' => $record->email.($record->is_superadmin ? ' · super administrador' : '')],
            'role' => $record->role?->name ?? '—',
            'status' => $this->status($record),
            'last_login_at' => self::dateTime($record->last_login_at),
        ];
    }

    public function title(Model $record): string
    {
        return $record->name;
    }

    public function subtitle(Model $record): ?string
    {
        return $record->email;
    }

    public function situations(): array
    {
        return [
            'ativos' => ['Ativos', static fn (Builder $query) => $query->where('active', true)],
            'primeiro-acesso' => ['Aguardando 1º acesso', static fn (Builder $query) => $query->where('active', true)->whereNull('password')],
            'inativos' => ['Inativos', static fn (Builder $query) => $query->where('active', false)],
            'todos' => ['Todos', static fn (Builder $query) => $query],
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('perfil', 'Perfil', self::roleOptions(), static fn (Builder $query, string $id) => $query->where('role_id', $id)),
            Filter::dateRange('acesso', 'Último acesso', 'last_login_at'),
        ];
    }

    public function search(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
    }

    public function sortable(): array
    {
        return ['name' => 'name', 'last_login_at' => 'last_login_at'];
    }

    public function order(Builder $query, ?string $situation): Builder
    {
        return $query->orderBy('name');
    }

    public function detail(Model $record, User $user): array
    {
        return [[
            'title' => 'Dados',
            'items' => [
                self::item('Foto', AvatarController::url($record), 'image'),
                self::item('E-mail', $record->email, copy: true),
                self::item('Perfil', $record->role?->name),
                self::item('Super administrador', $record->is_superadmin ? 'Sim' : 'Não'),
                self::item('Verificação em duas etapas', ($record->two_factor_confirmed_at !== null ? 'Ligada' : 'Desligada').($record->requiresMfa() ? ' (obrigatória)' : '')),
                self::item('Página inicial', self::homeOptions()[$record->home_path ?? '/'] ?? $record->home_path),
                self::item('Situação', $this->status($record)['text']),
                self::item('Último acesso', self::dateTime($record->last_login_at), 'datetime'),
                self::item('Cadastrado em', self::dateTime($record->created_at), 'datetime'),
            ],
        ]];
    }

    public function form(User $user, ?Model $record): array
    {
        return array_values(array_filter([
            Field::text('name', 'Nome')->required(),
            Field::email('email', 'E-mail')->required()->help($record === null ? 'O link de primeiro acesso vai para este e-mail.' : null),
            Field::select('role_id', 'Perfil', self::roleOptions())->required()->help('O que a pessoa pode ver e fazer. Os perfis são editados em Administração → Perfis.'),
            Field::select('home_path', 'Página inicial', self::homeOptions())->default('/')->help('A tela que abre quando a pessoa entra.'),
            // Super administrador: sempre obrigatória (ADR-019). Para os outros, o administrador pode exigir de alguém, além
            // do que o perfil já exige.
            $record?->is_superadmin
                ? Field::note('Verificação em duas etapas: obrigatória para super administrador.')
                : tap(
                    Field::boolean('requires_mfa', 'Exige verificação em duas etapas')->help('A pessoa só entra com o código do celular. Sem o MFA configurado, configura no próximo acesso.'),
                    // Marcou "Super administrador" no formulário: o MFA passa a ser obrigatório, a opção some.
                    static fn (Field $field) => $user->is_superadmin ? $field->when('is_superadmin', false) : $field,
                ),
            $record === null ? null : Field::boolean('active', 'Ativo')->help('Desativado não entra mais e sai na próxima ação. Nada é apagado.'),
            Field::file('avatar', 'Foto', 'image/jpeg,image/png,image/webp', 5120)->help('JPG, PNG ou WEBP, até 5 MB. O sistema recorta em quadrado.'),
            $record?->avatar_updated_at === null ? null : Field::boolean('remove_avatar', 'Tirar a foto atual'),
            // Só um super administrador vê e muda este campo (ADR-019). A Action confere de novo.
            $user->is_superadmin ? Field::boolean('is_superadmin', 'Super administrador')->help('Passa em todas as permissões e vê o painel do sistema. MFA obrigatório.') : null,
        ]));
    }

    public function formValues(User $user, Model $record): array
    {
        return [
            'name' => $record->name,
            'email' => $record->email,
            'role_id' => $record->role_id,
            'home_path' => $record->home_path ?? '/',
            'active' => $record->active,
            'avatar' => null,
            'requires_mfa' => $record->requires_mfa,
            'remove_avatar' => false,
            ...($user->is_superadmin ? ['is_superadmin' => $record->is_superadmin] : []),
        ];
    }

    public function create(User $user, array $data): Model
    {
        return app(CreateUser::class)($user, self::clean($data));
    }

    public function update(User $user, Model $record, array $data): void
    {
        app(UpdateUser::class)($user, $record, self::clean($data));
    }

    public function actions(): array
    {
        return [new ResendAccess, new RevokeSessions, new SetActive(false), new SetActive(true), new ResetMfa];
    }

    /**
     * @return array{text: string, tone: string}
     */
    private function status(User $user): array
    {
        return match (true) {
            ! $user->active => self::badge('Inativo'),
            ! $user->hasPassword() => self::badge('Aguardando 1º acesso', 'warning'),
            default => self::badge('Ativo', 'success'),
        };
    }

    /** @return array<int, string> */
    private static function roleOptions(): array
    {
        return Role::options();
    }

    /**
     * As telas que podem ser a página inicial: o Início e as telas de lista/cadastro registradas (menos as de módulo
     * desligado, ADR-037).
     *
     * @return array<string, string>
     */
    public static function homeOptions(): array
    {
        $options = ['/' => 'Início'];
        foreach (config('screens.resources', []) as $class) {
            if ($class::module() !== null && ! app(ModuleSwitch::class)->enabled($class::module())) {
                continue;
            }
            $options[$class::path()] = $class::group().' → '.$class::label();
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function clean(array $data): array
    {
        $data['role_id'] = isset($data['role_id']) ? (int) $data['role_id'] : null;
        $data['home_path'] = ($data['home_path'] ?? '/') === '/' ? null : $data['home_path'];

        return $data;
    }
}
