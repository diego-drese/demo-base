<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Account;
use App\Domain\Identity\Accounts;
use App\Domain\Identity\DeviceSessions;
use App\Domain\Shared\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Sair: encerra a sessão deste aparelho, registra na auditoria e invalida a sessão do Laravel. */
final class LogOut
{
    public function __construct(private readonly DeviceSessions $sessions, private readonly AuditLogger $audit) {}

    public function __invoke(Request $request): void
    {
        $user = Accounts::current();
        $current = $this->sessions->current($request);
        if ($current !== null) {
            $this->sessions->revoke($current, 'logout');
        }
        if ($user instanceof Account) {
            $this->audit->record('auth.logout', $user, metadata: array_filter(['device' => $current?->device_label]), actor: $user);
        }

        if ($user !== null) {
            Auth::guard($user->guardName())->logout();
        }
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
