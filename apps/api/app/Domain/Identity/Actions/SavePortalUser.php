<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Avatars;
use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Models\PortalUser;
use DomainException;
use Illuminate\Http\UploadedFile;

/**
 * Cadastrar e alterar um cliente do portal (tela da equipe "Clientes do portal", ADR-025). Novo nasce sem senha e
 * recebe o link de primeiro acesso (o mesmo link de entrar). Desativar encerra as sessões dele.
 */
final class SavePortalUser
{
    public function __construct(private readonly SendAccessLink $sendAccessLink, private readonly Avatars $avatars, private readonly DeviceSessions $sessions) {}

    /**
     * @param  array{name: string, email: string, phone?: string|null, active?: bool, avatar?: UploadedFile|null, remove_avatar?: bool}  $data
     */
    public function __invoke(?PortalUser $user, array $data): PortalUser
    {
        $email = mb_strtolower(trim($data['email']));
        if (PortalUser::query()->where('email', $email)->when($user !== null, fn ($query) => $query->whereKeyNot($user->id))->exists()) {
            throw new DomainException('Já existe um cliente com este e-mail.');
        }

        $isNew = $user === null;
        $user ??= new PortalUser;
        $wasActive = $isNew || $user->active;
        $user->fill([
            'name' => trim($data['name']),
            'email' => $email,
            'phone' => ($data['phone'] ?? null) ?: null,
            'active' => $isNew ? true : (bool) ($data['active'] ?? $user->active),
        ])->save();

        if (! $user->active && $wasActive) {
            $this->sessions->revokeAll($user, 'deactivated');
        }
        if (($data['avatar'] ?? null) instanceof UploadedFile) {
            $this->avatars->store($user, $data['avatar']);
        } elseif ($data['remove_avatar'] ?? false) {
            $this->avatars->remove($user);
        }
        if ($isNew) {
            $this->sendAccessLink->send($user, (int) config('identity.first_admin_link_minutes'));
        }

        return $user;
    }
}
