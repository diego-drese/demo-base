<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Models\DeviceSession;
use App\Domain\Shared\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Sessões por dispositivo (base: seadv2, simplificado): cada login abre uma, que dura SESSION_DAYS (padrão 30). A pessoa
 * vê os aparelhos e encerra os que quiser; o administrador encerra as de alguém. O aparelho é reconhecido por um cookie
 * próprio, que dura mais que qualquer sessão.
 */
final class DeviceSessions
{
    public const string SESSION_KEY = 'device_session_id';

    public const string DEVICE_COOKIE = 'demo_device';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Abre a sessão do dispositivo e guarda o id na sessão do Laravel.
     *
     * @return array{0: DeviceSession, 1: bool} a sessão e se é um aparelho novo para quem já tinha entrado de outro
     */
    public function start(Account $user, Request $request): array
    {
        $deviceId = $this->deviceId($request);
        $known = DeviceSession::query()->where('user_type', $user->accountType())->where('user_id', $user->id);
        $hadOthers = (clone $known)->exists();
        $knownDevice = (clone $known)->where('device_id', $deviceId)->exists();

        $session = DeviceSession::query()->create([
            'user_type' => $user->accountType(),
            'user_id' => $user->id,
            'device_id' => $deviceId,
            'device_label' => self::label((string) $request->userAgent()),
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'created_at' => CarbonImmutable::now(),
            'last_seen_at' => CarbonImmutable::now(),
            'expires_at' => CarbonImmutable::now()->addDays((int) config('identity.session_days')),
        ]);

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $session->id);
        }
        Cookie::queue(Cookie::make(self::DEVICE_COOKIE, $deviceId, 60 * 24 * 400, httpOnly: true, sameSite: 'lax'));

        return [$session, $hadOthers && ! $knownDevice];
    }

    public function current(Request $request): ?DeviceSession
    {
        $id = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        return $id === null ? null : DeviceSession::query()->find($id);
    }

    /** @return Collection<int, DeviceSession> as que ainda valem, a mais recente primeiro */
    public function activeOf(Account $user): Collection
    {
        return DeviceSession::query()->where('user_type', $user->accountType())->where('user_id', $user->id)
            ->whereNull('revoked_at')->where('expires_at', '>', now())->orderByDesc('last_seen_at')->get();
    }

    public function revoke(DeviceSession $session, string $reason): void
    {
        if ($session->revoked_at === null) {
            $session->forceFill(['revoked_at' => now(), 'revoked_reason' => $reason])->save();
            $user = Accounts::find($session->user_type, $session->user_id);
            if ($user !== null) {
                // "Não fui eu" chega sem login: quem age é a dona da conta, pelo link do e-mail.
                match ($reason) {
                    'logout' => null, // a Action LogOut registra a saída
                    'not_me' => $this->audit->record('auth.not_me', $user, metadata: ['device' => $session->device_label, 'ip' => $session->ip], actor: $user),
                    default => $this->audit->record('auth.session_ended', $user, metadata: ['reason' => $reason, 'device' => $session->device_label]),
                };
            }
        }
    }

    /** Encerra todas as sessões da pessoa (troca de senha, desativação, administrador), menos a indicada. */
    public function revokeAll(Account $user, string $reason, ?int $exceptId = null): int
    {
        $count = DeviceSession::query()->where('user_type', $user->accountType())->where('user_id', $user->id)->whereNull('revoked_at')
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->update(['revoked_at' => now(), 'revoked_reason' => $reason]);
        if ($count > 0) {
            $this->audit->record('auth.sessions_ended', $user, metadata: ['reason' => $reason, 'count' => $count]);
        }

        return $count;
    }

    private function deviceId(Request $request): string
    {
        $cookie = (string) $request->cookie(self::DEVICE_COOKIE, '');

        return Str::isUuid($cookie) ? $cookie : (string) Str::uuid7();
    }

    /** "Chrome no macOS", "Safari no iPhone"… o bastante para a pessoa reconhecer o aparelho. */
    public static function label(string $userAgent): string
    {
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Navegador',
        };
        $system = match (true) {
            str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Mac OS X'), str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'sistema desconhecido',
        };

        return "{$browser} no {$system}";
    }
}
