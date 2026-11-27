<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Os fronts viraram configuração (config/terms.php, ADR-030): cada documento vale para um front ("equipe", "portal"...)
 * ou para "todos", e o aceite guarda de qual front veio. Converte o que foi gravado com os valores antigos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('term_acceptances', function (Blueprint $table): void {
            $table->string('front', 40)->nullable()->after('version_id');
        });
        Schema::table('term_documents', function (Blueprint $table): void {
            $table->string('audience', 40)->change();
        });

        foreach (['user' => 'equipe', 'portal_user' => 'portal', 'all' => 'todos'] as $old => $new) {
            DB::table('term_documents')->where('audience', $old)->update(['audience' => $new]);
        }
        foreach (['user' => 'equipe', 'portal_user' => 'portal'] as $account => $front) {
            DB::table('term_acceptances')->where('account_type', $account)->update(['front' => $front]);
        }

        // A auditoria passa a mostrar o front pelo nome: corrige o que já foi gravado com o valor antigo.
        $labels = ['all' => 'Todos', 'user' => 'Equipe', 'portal_user' => 'Portal', 'todos' => 'Todos', 'equipe' => 'Equipe', 'portal' => 'Portal'];
        foreach (DB::table('audit_events')->where('resource_type', 'term_document')->whereNotNull('changes')->get(['id', 'changes']) as $event) {
            $changes = json_decode((string) $event->changes, true);
            foreach (['before', 'after'] as $side) {
                if (isset($changes[$side]['audience'])) {
                    $changes[$side]['audience'] = $labels[$changes[$side]['audience']] ?? $changes[$side]['audience'];
                }
            }
            DB::table('audit_events')->where('id', $event->id)->update(['changes' => json_encode($changes, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        Schema::table('term_acceptances', function (Blueprint $table): void {
            $table->dropColumn('front');
        });
    }
};
