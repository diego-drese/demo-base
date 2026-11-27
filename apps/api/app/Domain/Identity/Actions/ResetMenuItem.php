<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\MenuItem;

/** "Voltar ao padrão do código" (ADR-031): apaga as trocas feitas na tela. */
final class ResetMenuItem
{
    public function __invoke(MenuItem $item): void
    {
        $item->fill(['label' => null, 'group_label' => null, 'icon' => null, 'sort' => null, 'hidden' => false])->save();
    }
}
