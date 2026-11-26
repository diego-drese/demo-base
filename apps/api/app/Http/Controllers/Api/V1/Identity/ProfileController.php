<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Account;
use App\Domain\Identity\Actions\ChangePassword;
use App\Domain\Identity\Actions\UpdateOwnProfile;
use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Models\DeviceSession;
use App\Domain\Identity\PasswordPolicy;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * "Meu perfil": nome, foto, senha e os aparelhos com sessão aberta. Controller fino: as regras estão nas Actions e nos
 * serviços de app/Domain/Identity.
 */
final class ProfileController
{
    public function __construct(private readonly DeviceSessions $sessions) {}

    public function update(Request $request, UpdateOwnProfile $update, SessionController $session): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'file', 'max:5120'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        try {
            $update($this->user($request), $data['name'], $request->file('avatar'), (bool) ($data['remove_avatar'] ?? false));
        } catch (DomainException $refusal) {
            throw ValidationException::withMessages(['avatar' => $refusal->getMessage()]);
        }

        return $session->show($request);
    }

    /** Preferências da pessoa: por enquanto, o tema (auto, light, dark), que segue a pessoa em outro aparelho (ADR-028). */
    public function preferences(Request $request): JsonResponse
    {
        $data = $request->validate(['theme' => ['required', 'in:auto,light,dark']]);
        $user = $this->user($request);
        $user->forceFill(['theme' => $data['theme']])->save();

        return response()->json(['data' => ['theme' => $data['theme']]]);
    }

    public function password(Request $request, ChangePassword $change): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'max:500', 'confirmed', PasswordPolicy::rule()],
        ]);

        try {
            $others = $change($this->user($request), $data['current_password'], $data['password'], $this->sessions->current($request)?->id);
        } catch (DomainException $refusal) {
            throw ValidationException::withMessages(['current_password' => $refusal->getMessage()]);
        }

        return response()->json(['data' => ['other_sessions_closed' => $others]]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $current = $this->sessions->current($request)?->id;

        return response()->json(['data' => $this->sessions->activeOf($this->user($request))->map(fn (DeviceSession $session) => [
            'id' => $session->id,
            'device' => $session->device_label,
            'ip' => $session->ip,
            'created_at' => $session->created_at->toIso8601String(),
            'last_seen_at' => $session->last_seen_at->toIso8601String(),
            'expires_at' => $session->expires_at->toIso8601String(),
            'current' => $session->id === $current,
        ])->values()]);
    }

    public function revoke(Request $request, int $id): JsonResponse
    {
        $user = $this->user($request);
        $session = DeviceSession::query()->where('user_type', $user->accountType())->where('user_id', $user->id)->findOrFail($id);
        $this->sessions->revoke($session, 'self');

        return response()->json(['data' => ['revoked' => true]]);
    }

    public function revokeOthers(Request $request): JsonResponse
    {
        $count = $this->sessions->revokeAll($this->user($request), 'self', $this->sessions->current($request)?->id);

        return response()->json(['data' => ['revoked' => $count]]);
    }

    private function user(Request $request): Account
    {
        $user = $request->user();
        abort_unless($user instanceof Account, 403);

        return $user;
    }
}
