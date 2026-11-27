<?php

declare(strict_types=1);

namespace App\Domain\Terms\Ports;

/**
 * O que cada pessoa ainda precisa aceitar (ADR-030), para o "quem sou eu" e o bloqueio da API. O front vem do cabeçalho
 * X-Front (Terms\Fronts::of); a pessoa é o tipo de conta ("user", "portal_user") + o id.
 */
interface PendingTerms
{
    /**
     * As versões em vigor, obrigatórias neste front, que a pessoa ainda não aceitou.
     *
     * @return list<array{document_id: int, version_id: int, slug: string, name: string, number: int, summary: ?string, published_at: string}>
     */
    public function pending(string $front, string $accountType, int $accountId): array;

    /** Uma assinatura das versões obrigatórias em vigor no front (muda a cada publicação): a sessão guarda a já conferida. */
    public function signature(string $front): string;
}
