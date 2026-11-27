<?php

declare(strict_types=1);

namespace App\Domain\Terms\Actions;

use App\Domain\Terms\Fronts;
use App\Domain\Terms\Models\TermAcceptance;
use App\Domain\Terms\Models\TermVersion;
use Carbon\CarbonImmutable;
use DomainException;

/**
 * Registrar o aceite de uma versão (ADR-030), com a prova: quem, quando, IP e aparelho. Só a versão em vigor de um
 * documento do front da pessoa. Aceitar de novo não duplica.
 */
final class AcceptVersion
{
    /**
     * @param  string  $front  o app de onde a pessoa aceitou (config/terms.php)
     * @param  array{type: string, id: int, name: string, email: ?string}  $account
     * @param  array{ip: ?string, user_agent: ?string, device: ?string}  $origin
     */
    public function __invoke(TermVersion $version, string $front, array $account, array $origin): TermAcceptance
    {
        $document = $version->document;
        if ($version->isDraft() || $document->current_version_id !== $version->id) {
            throw new DomainException('Esta versão não está mais em vigor. Recarregue a página.');
        }
        if (! Fronts::covers($document->audience, $front) || (Fronts::all()[$front]['account'] ?? null) !== $account['type']) {
            throw new DomainException('Este documento não vale para a sua conta.');
        }

        $existing = TermAcceptance::query()->where('version_id', $version->id)->where('account_type', $account['type'])->where('account_id', $account['id'])->first();

        return $existing ?? TermAcceptance::query()->create([
            'document_id' => $document->id,
            'version_id' => $version->id,
            'front' => $front,
            'account_type' => $account['type'],
            'account_id' => $account['id'],
            'account_name' => mb_substr($account['name'], 0, 120),
            'account_email' => $account['email'],
            'accepted_at' => CarbonImmutable::now(),
            'ip' => $origin['ip'],
            'user_agent' => $origin['user_agent'] === null ? null : mb_substr($origin['user_agent'], 0, 500),
            'device' => $origin['device'],
        ]);
    }
}
