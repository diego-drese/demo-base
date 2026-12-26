<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Account;
use App\Domain\Identity\Actions\LogInWithPassword;
use App\Domain\Identity\Actions\LogOut;
use App\Domain\Identity\Exceptions\InvalidCredentials;
use App\Domain\Identity\Mfa;
use App\Domain\Identity\Models\User;
use App\Domain\System\Ports\Branding;
use App\Domain\Terms\Fronts;
use App\Domain\Terms\Ports\PendingTerms;
use App\Support\Modules\ModuleSwitch;
use App\Support\Time\LocalTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
            $user = $logIn($data['email'], $data['password'], $request, AccountType::of($request));
        } catch (InvalidCredentials $refusal) {
            throw ValidationException::withMessages(['email' => $refusal->getMessage()]);
        }

        return $this->me($user);
    }

    /** O que a tela de entrar oferece além da senha e do link (só o portal pode ter Google). */
    public function options(Request $request): JsonResponse
    {
        $portal = AccountType::of($request) === 'portal_user';

        return response()->json(['data' => [
            'google' => $portal && GoogleLoginController::enabled() ? '/api/v1/portal/auth/google/redirect' : null,
            'product' => ['name' => app(Branding::class)->name()],
        ]]);
    }

    public function show(Request $request): JsonResponse
    {
        $user = AccountType::user($request);
        abort_if($user === null, 401);

        return $this->me($user);
    }

    public function destroy(Request $request, LogOut $logOut): Response
    {
        $logOut($request);

        return response()->noContent();
    }

    private function me(Account $user): JsonResponse
    {
        // O cliente do portal não tem perfil nem permissões: só o que é dele.
        $team = $user instanceof User;
        $mfa = app(Mfa::class);
        $request = request();

        return response()->json(['data' => [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => AvatarController::url($user, 64),
                'home_path' => $team ? $user->home_path : null,
                'is_superadmin' => $team && $user->is_superadmin,
            ],
            'role' => ! $team || $user->profile() === null ? null : ['key' => $user->profile()->key, 'name' => $user->profile()->name],
            // Super administrador e Administrador podem tudo ("*"); os outros, o que o perfil concede. O front só esconde.
            'permissions' => ! $team ? [] : ($user->canEverything() ? ['*'] : array_values($user->profile()->permissions ?? [])),
            // O app leva para a tela do código (ou de configurar) enquanto `passed` for falso e for exigido ou estiver ligado.
            'mfa' => [
                'required' => $mfa->required($user),
                'enabled' => $mfa->enabled($user),
                'passed' => $request->hasSession() && $request->session()->get(Mfa::SESSION_PASSED) !== null,
            ],
            // Claro, escuro ou automático: o app aplica e guarda no navegador (ADR-028). Quem não escolheu fica no escuro.
            'preferences' => ['theme' => $user->theme ?? 'dark'],
            // Termos obrigatórios publicados que a pessoa ainda não aceitou: o app leva para /termos/aceitar (ADR-030).
            'terms_pending' => count(app(PendingTerms::class)->pending(Fronts::of($request, $user->accountType()), $user->accountType(), (int) $user->id)),
            'product' => ['name' => app(Branding::class)->name()],
            // O fuso e o idioma em que a pessoa vê e digita as datas: a API manda em UTC, o app converte (ADR-033).
            'locale' => ['timezone' => app(LocalTime::class)->zone(), 'language' => str_replace('_', '-', (string) config('app.locale'))],
            // Os módulos ligados em Plataforma → Módulos (ADR-037): o app esconde o que é de módulo desligado.
            'modules' => app(ModuleSwitch::class)->enabledSlugs(),
        ]]);
    }
}
