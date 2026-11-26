<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\LogInWithPassword;
use App\Domain\Identity\Exceptions\InvalidCredentials;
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
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }

    private function me(User $user): JsonResponse
    {
        return response()->json(['data' => [
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            // O catálogo de permissões e os perfis chegam no bloco 6; até lá, ninguém tem nenhuma.
            'permissions' => [],
            'product' => ['name' => config('app.name')],
        ]]);
    }
}
