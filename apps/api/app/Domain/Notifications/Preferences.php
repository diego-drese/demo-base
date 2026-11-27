<?php

declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Models\Preference;
use App\Domain\Notifications\Ports\Recipient;

/**
 * O que cada pessoa quer receber por e-mail e por push, tipo a tipo (ADR-029). "No sistema" não se desliga. Sem
 * escolha da pessoa, vale o padrão do tipo no catálogo.
 */
final class Preferences
{
    public function enabled(Recipient $recipient, string $type, Channel $channel): bool
    {
        if ($channel === Channel::InApp) {
            return true;
        }
        $chosen = Preference::query()->where('recipient_type', $recipient->accountType())->where('recipient_id', $recipient->getAuthIdentifier())
            ->where('type', $type)->where('channel', $channel->value)->value('enabled');

        return $chosen === null ? in_array($channel, Catalog::get($type)['channels'], true) : (bool) $chosen;
    }

    /**
     * Os tipos desta pessoa com o que está ligado em cada canal (a tela "Meu perfil → Notificações").
     *
     * @return list<array{type: string, label: string, group: string, critical: bool, email: bool, push: bool}>
     */
    public function of(Recipient $recipient): array
    {
        $rows = [];
        foreach (Catalog::for($recipient) as $key => $type) {
            $rows[] = [
                'type' => $key,
                'label' => $type['label'],
                'group' => $type['group'],
                'critical' => $type['critical'],
                'email' => $this->enabled($recipient, $key, Channel::Email),
                'push' => $this->enabled($recipient, $key, Channel::Push),
            ];
        }

        return $rows;
    }

    /** @param list<array{type: string, email?: bool, push?: bool}> $choices */
    public function save(Recipient $recipient, array $choices): void
    {
        $allowed = Catalog::for($recipient);
        foreach ($choices as $choice) {
            if (! isset($allowed[$choice['type']])) {
                continue;
            }
            foreach ([Channel::Email, Channel::Push] as $channel) {
                if (! array_key_exists($channel->value, $choice)) {
                    continue;
                }
                Preference::query()->updateOrCreate(
                    ['recipient_type' => $recipient->accountType(), 'recipient_id' => $recipient->getAuthIdentifier(), 'type' => $choice['type'], 'channel' => $channel->value],
                    ['enabled' => (bool) $choice[$channel->value]],
                );
            }
        }
    }
}
