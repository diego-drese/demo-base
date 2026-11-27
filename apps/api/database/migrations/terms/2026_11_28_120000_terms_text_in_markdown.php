<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * O texto dos termos passou de HTML (editor visual) para Markdown (ADR-030). Converte o que já foi gravado antes da
 * troca: títulos, parágrafos, negrito, itálico, listas e citações. Direto na tabela, porque a versão publicada não muda
 * pelo model (aqui o texto continua o mesmo, só muda a escrita).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('term_versions')->where('body', 'like', '%<%>%')->get(['id', 'body']) as $version) {
            DB::table('term_versions')->where('id', $version->id)->update(['body' => self::markdown((string) $version->body)]);
        }
    }

    public function down(): void {}

    private static function markdown(string $html): string
    {
        $text = preg_replace([
            '#<h1[^>]*>(.*?)</h1>#si', '#<h2[^>]*>(.*?)</h2>#si', '#<h[34][^>]*>(.*?)</h[34]>#si',
            '#<(strong|b)>(.*?)</\1>#si', '#<(em|i)>(.*?)</\1>#si',
            '#<li[^>]*>(.*?)</li>#si', '#<blockquote[^>]*>(.*?)</blockquote>#si', '#<hr\s*/?>#i', '#<br\s*/?>#i', '#</(p|ul|ol|div)>#i',
        ], [
            "\n# $1\n\n", "\n## $1\n\n", "\n### $1\n\n",
            '**$2**', '_$2_',
            "- $1\n", "\n> $1\n\n", "\n---\n\n", "\n", "\n\n",
        ], $html) ?? $html;

        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }
};
