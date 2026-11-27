<?php

declare(strict_types=1);

namespace App\Domain\Terms;

use App\Domain\Terms\Ports\PendingTerms;
use App\Support\Modules\Module;

/**
 * Módulo Terms (ADR-030): a central de termos e políticas. Cada documento vale para um front (equipe, portal ou os dois);
 * cada versão publicada é imutável e pede um aceite novo. Quem aceitou a anterior é avisado pela central de
 * notificações, pela fila. A API barra quem tem termo obrigatório pendente (EnsureTermsAccepted).
 */
final class TermsModule extends Module
{
    public function name(): string
    {
        return 'Terms';
    }

    public function bindings(): array
    {
        return [PendingTerms::class => CurrentTerms::class];
    }
}
