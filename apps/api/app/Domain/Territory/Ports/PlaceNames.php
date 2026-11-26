<?php

declare(strict_types=1);

namespace App\Domain\Territory\Ports;

/**
 * O que outros módulos podem saber de estados e cidades (ADR-016/023): só os nomes, pelo código do IBGE.
 * Ex.: o histórico de um contato mostra "Porto Alegre", não 4314902.
 */
interface PlaceNames
{
    /** "Porto Alegre · RS", ou null se não existe. */
    public function city(int $id): ?string;

    /** "RS", ou null. */
    public function state(int $id): ?string;

    /**
     * @param  list<int>  $ids
     * @return array<int, string> código → sigla
     */
    public function states(array $ids): array;
}
