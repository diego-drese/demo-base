<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Notifications;

use App\Domain\Identity\DeviceSessions;
use App\Domain\Notifications\Models\Notification;
use App\Domain\Notifications\Models\PushSubscription;
use App\Domain\Notifications\Ports\Notifier;
use App\Domain\Notifications\Ports\PushSender;
use App\Domain\Notifications\Ports\Recipient;
use App\Domain\Notifications\Preferences;
use App\Http\Controllers\Api\V1\Identity\AccountType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A central de notificações de quem está logado (ADR-029): o sino, a tela, as preferências e o push do aparelho.
 * Serve à equipe (/api/v1/me/notifications) e ao cliente do portal (/api/v1/portal/me/notifications).
 */
final class NotificationsController
{
    public function index(Request $request): JsonResponse
    {
        $me = $this->me($request);
        $only = $request->validate(['filtro' => ['nullable', 'in:nao-lidas,todas'], 'page' => ['nullable', 'integer', 'min:1']]);
        $page = Notification::query()->of($me->accountType(), $me->getAuthIdentifier())
            ->when(($only['filtro'] ?? 'nao-lidas') === 'nao-lidas', fn ($query) => $query->whereNull('read_at'))
            ->orderByDesc('id')->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn (Notification $n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'body' => $n->body,
                'url' => $n->url,
                'critical' => $n->critical,
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at->toIso8601String(),
            ])->all(),
            'meta' => ['unread' => $this->unread($me), 'total' => $page->total(), 'page' => $page->currentPage(), 'pages' => $page->lastPage()],
        ]);
    }

    /** O número do sino (o app pergunta a cada 30 s). */
    public function count(Request $request): JsonResponse
    {
        return response()->json(['data' => ['unread' => $this->unread($this->me($request))]]);
    }

    public function read(Request $request, int $id): JsonResponse
    {
        $me = $this->me($request);
        Notification::query()->of($me->accountType(), $me->getAuthIdentifier())->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);
        Notification::forgetUnread($me->accountType(), $me->getAuthIdentifier());

        return response()->json(['data' => ['unread' => $this->unread($me)]]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $me = $this->me($request);
        Notification::query()->of($me->accountType(), $me->getAuthIdentifier())->whereNull('read_at')->update(['read_at' => now()]);
        Notification::forgetUnread($me->accountType(), $me->getAuthIdentifier());

        return response()->json(['data' => ['unread' => 0]]);
    }

    public function preferences(Request $request, Preferences $preferences, PushSender $push): JsonResponse
    {
        $me = $this->me($request);

        return response()->json(['data' => [
            'types' => $preferences->of($me),
            'push' => [
                'available' => $push->enabled(),
                'public_key' => $push->publicKey(),
                'devices' => PushSubscription::query()->where('recipient_type', $me->accountType())->where('recipient_id', $me->getAuthIdentifier())->count(),
            ],
        ]]);
    }

    public function savePreferences(Request $request, Preferences $preferences, PushSender $push): JsonResponse
    {
        $data = $request->validate([
            'types' => ['required', 'array', 'max:200'],
            'types.*.type' => ['required', 'string', 'max:60'],
            'types.*.email' => ['sometimes', 'boolean'],
            'types.*.push' => ['sometimes', 'boolean'],
        ]);
        $preferences->save($this->me($request), $data['types']);

        return $this->preferences($request, $preferences, $push);
    }

    /** O navegador aceitou o push: guarda a inscrição deste aparelho (a mesma endpoint troca de dono, se for o caso). */
    public function subscribe(Request $request): Response
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:500', 'starts_with:https://'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);
        $me = $this->me($request);
        PushSubscription::query()->updateOrCreate(['endpoint' => $data['endpoint']], [
            'recipient_type' => $me->accountType(),
            'recipient_id' => $me->getAuthIdentifier(),
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'device_label' => DeviceSessions::label((string) $request->userAgent()),
        ]);

        return response()->noContent();
    }

    public function unsubscribe(Request $request): Response
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:500']]);
        $me = $this->me($request);
        PushSubscription::query()->where('endpoint', $data['endpoint'])->where('recipient_type', $me->accountType())->where('recipient_id', $me->getAuthIdentifier())->delete();

        return response()->noContent();
    }

    /** "Enviar notificação de teste" (rodada 07): no sino e no push deste e dos outros aparelhos da pessoa. */
    public function test(Request $request, Notifier $notifier): JsonResponse
    {
        $notifier->notify('general.test', [$this->me($request)], 'Notificação de teste', 'Se você está vendo isto no aparelho, o push está funcionando.', '/notificacoes');

        return response()->json(['data' => ['message' => 'Enviada. Confira o sino e o aparelho.']], 202);
    }

    private function me(Request $request): Recipient
    {
        $user = AccountType::user($request);
        abort_unless($user instanceof Recipient, 401);

        return $user;
    }

    private function unread(Recipient $me): int
    {
        return Notification::unreadCount($me->accountType(), $me->getAuthIdentifier());
    }
}
