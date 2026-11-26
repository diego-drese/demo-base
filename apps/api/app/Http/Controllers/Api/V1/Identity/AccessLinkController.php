<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Actions\CompleteAccess;
use App\Domain\Identity\Actions\SendAccessLink;
use App\Domain\Identity\PasswordPolicy;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Primeiro acesso, esqueci a senha e entrar sem senha, pelo mesmo caminho (base: seadv2): o link de uso único por
 * e-mail abre a tela de definir a senha. Pedido para e-mail inexistente responde igual (não revela quem existe).
 */
final class AccessLinkController
{
    public function request(Request $request, SendAccessLink $send): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $send($data['email'], type: AccountType::of($request));

        return response()->json(['data' => ['sent' => true, 'minutes' => (int) config('identity.access_link_minutes')]], 202);
    }

    public function show(Request $request, string $token, CompleteAccess $access): JsonResponse
    {
        $user = $access->preview($token, AccountType::of($request));
        if ($user === null) {
            throw ValidationException::withMessages(['token' => 'Link inválido ou vencido. Peça um novo na tela de entrar.']);
        }

        return response()->json(['data' => [
            'name' => $user->name,
            'email' => $user->email,
            'first_access' => ! $user->hasPassword(),
            'password_hint' => PasswordPolicy::hint(),
        ]]);
    }

    public function complete(Request $request, string $token, CompleteAccess $access, SessionController $session): JsonResponse
    {
        $firstAccess = $access->preview($token, AccountType::of($request))?->hasPassword() === false;
        $data = $request->validate([
            'password' => [$firstAccess ? 'required' : 'nullable', 'string', 'max:500', 'confirmed', PasswordPolicy::rule()],
        ]);

        try {
            $access($token, $data['password'] ?? null, $request, AccountType::of($request));
        } catch (DomainException $refusal) {
            throw ValidationException::withMessages(['token' => $refusal->getMessage()]);
        }

        return $session->show($request);
    }
}
