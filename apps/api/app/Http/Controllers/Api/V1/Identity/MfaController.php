<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Identity;

use App\Domain\Identity\Account;
use App\Domain\Identity\Mfa;
use App\Domain\System\Ports\Branding;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Configurar, confirmar, informar e desligar o código do aplicativo autenticador (base: seadv2). */
final class MfaController
{
    public function __construct(private readonly Mfa $mfa) {}

    public function setup(Request $request): JsonResponse
    {
        $user = $this->user($request);
        // Reconfigurar com o MFA ligado exige ter passado pelo código nesta sessão.
        abort_if($this->mfa->enabled($user) && $request->session()->get(Mfa::SESSION_PASSED) === null, 403, 'Informe o código atual antes de reconfigurar.');

        return response()->json(['data' => $this->mfa->start($user, app(Branding::class)->name())]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $codes = $this->mfa->confirm($this->user($request), $data['code']);
        if ($codes === null) {
            throw ValidationException::withMessages(['code' => 'Código incorreto. Confira se o horário do celular está certo e tente de novo.']);
        }
        $request->session()->put(Mfa::SESSION_PASSED, now()->toIso8601String());

        return response()->json(['data' => ['recovery_codes' => $codes]]);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        if (! $this->mfa->verify($this->user($request), $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Código incorreto.']);
        }
        $request->session()->put(Mfa::SESSION_PASSED, now()->toIso8601String());

        return response()->json(['data' => ['passed' => true]]);
    }

    public function disable(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        try {
            $this->mfa->disable($this->user($request), $data['code']);
        } catch (DomainException $refusal) {
            throw ValidationException::withMessages(['code' => $refusal->getMessage()]);
        }

        return response()->json(['data' => ['enabled' => false]]);
    }

    private function user(Request $request): Account
    {
        $user = $request->user();
        abort_unless($user instanceof Account && $request->hasSession(), 403);

        return $user;
    }
}
