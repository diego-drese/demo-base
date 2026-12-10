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

    public function label(): string
    {
        return 'Termos e políticas';
    }

    public function description(): string
    {
        return 'Os termos de uso e as políticas, com versões e aceite obrigatório. Desligado, ninguém precisa aceitar.';
    }

    /** Módulo da casca: ligado até alguém desligar em Plataforma → Módulos (ADR-037). */
    public function enabledByDefault(): bool
    {
        return true;
    }

    /** Desligado, ninguém é barrado por termo pendente; os aceites ficam guardados. */
    public function whenDisabled(): array
    {
        return [PendingTerms::class => NoPendingTerms::class];
    }

    public function bindings(): array
    {
        return [PendingTerms::class => CurrentTerms::class];
    }
}
