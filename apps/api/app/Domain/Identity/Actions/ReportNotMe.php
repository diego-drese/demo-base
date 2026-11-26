<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Exceptions\InvalidAccessLink;
use App\Domain\Identity\LoginLinks;
use App\Domain\Identity\Mail\SessionReportedMail;
use App\Domain\Identity\Models\DeviceSession;
use App\Domain\Identity\Models\LoginLink;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\System\Ports\Branding;
use Illuminate\Support\Facades\Mail;

/**
 * "Não fui eu", pelo link do e-mail de aparelho novo, sem login: encerra aquela sessão na hora e avisa os super
 * administradores e os Administradores ativos (base: seadv2).
 */
final class ReportNotMe
{
    public function __construct(private readonly LoginLinks $links, private readonly DeviceSessions $sessions) {}

    public function preview(string $token): DeviceSession
    {
        return $this->session($this->links->peek($token, LoginLink::REVOKE_SESSION));
    }

    public function __invoke(string $token): DeviceSession
    {
        $link = $this->links->consume($token, LoginLink::REVOKE_SESSION);
        $session = $this->session($link);
        $this->sessions->revoke($session, 'not_me');

        $account = $link?->account;
        $admins = User::query()->where('active', true)
            ->where(fn ($query) => $query->where('is_superadmin', true)->orWhereHas('role', fn ($role) => $role->where('key', Role::ADMINISTRATOR)))
            ->pluck('email');
        foreach ($admins as $email) {
            Mail::to($email)->queue(new SessionReportedMail((string) ($account?->email ?? 'conta'), $session->device_label, $session->ip, app(Branding::class)->name()));
        }

        return $session;
    }

    private function session(?LoginLink $link): DeviceSession
    {
        $session = $link?->subject_id === null ? null : DeviceSession::query()->find($link->subject_id);
        if ($session === null) {
            throw new InvalidAccessLink;
        }

        return $session;
    }
}
