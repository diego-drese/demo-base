<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Sair: encerra a sessão deste aparelho, registra na auditoria e invalida a sessão do Laravel. */
final class LogOut
{
    public function __construct(private readonly DeviceSessions $sessions, private readonly AuditLogger $audit) {}

    public function __invoke(Request $request): void
    {
        $user = Auth::guard('web')->user();
        $current = $this->sessions->current($request);
        if ($current !== null) {
            $this->sessions->revoke($current, 'logout');
        }
        if ($user instanceof User) {
            $this->audit->record('auth.logout', $user, metadata: array_filter(['device' => $current?->device_label]), actor: $user);
        }

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
