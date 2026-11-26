<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\LogInWithPassword;
use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Exceptions\InvalidCredentials;
use App\Domain\Identity\Mfa;
use App\Domain\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Entrar com senha, sair e "quem sou eu" (o que o app precisa para montar a tela: a pessoa, as permissões e o produto).
 * Controller fino: a regra está nas Actions de app/Domain/Identity.
 */
final class SessionController
{
    public function store(Request $request, LogInWithPassword $logIn): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:500'],
        ]);

        try {
            $user = $logIn($data['email'], $data['password'], $request);
        } catch (InvalidCredentials $refusal) {
            throw ValidationException::withMessages(['email' => $refusal->getMessage()]);
        }

        return $this->me($user);
    }

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->me($user);
    }

    public function destroy(Request $request): Response
    {
        $current = app(DeviceSessions::class)->current($request);
        if ($current !== null) {
            app(DeviceSessions::class)->revoke($current, 'logout');
        }
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }

    private function me(User $user): JsonResponse
    {
        $user->loadMissing('role');
        $mfa = app(Mfa::class);
        $request = request();

        return response()->json(['data' => [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => AvatarController::url($user, 64),
                'home_path' => $user->home_path,
                'is_superadmin' => $user->is_superadmin,
            ],
            'role' => $user->role === null ? null : ['key' => $user->role->key, 'name' => $user->role->name],
            // Super administrador e Administrador podem tudo ("*"); os outros, o que o perfil concede. O front só esconde.
            'permissions' => $user->canEverything() ? ['*'] : array_values($user->role->permissions ?? []),
            // O app leva para a tela do código (ou de configurar) enquanto `passed` for falso e for exigido ou estiver ligado.
            'mfa' => [
                'required' => $mfa->required($user),
                'enabled' => $mfa->enabled($user),
                'passed' => $request->hasSession() && $request->session()->get(Mfa::SESSION_PASSED) !== null,
            ],
            'product' => ['name' => config('app.name')],
        ]]);
    }
}
