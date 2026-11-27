<?php

declare(strict_types=1);

namespace App\Domain\Terms;

use App\Support\SafeHtml;
use Illuminate\Support\Str;

/**
 * O texto dos termos é escrito em Markdown (ADR-030): títulos (#, ##), negrito, itálico, listas, citação e linha. A
 * versão guarda o Markdown; a API entrega também o HTML, só com essa formatação mínima (HTML digitado vira texto e o
 * SafeHtml tira links e atributos).
 */
final class TermsText
{
    public static function html(string $markdown): string
    {
        return SafeHtml::clean(Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]));
    }

    /** Normaliza o que foi digitado: quebras de linha do Windows e espaços sobrando nas pontas. */
    public static function clean(string $markdown): string
    {
        return trim(str_replace("\r\n", "\n", $markdown));
    }
}
