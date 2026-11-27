<?php

declare(strict_types=1);

namespace App\Domain\Terms;

use App\Domain\Terms\Models\TermAcceptance;
use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Models\TermVersion;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Quem aceitou o quê (ADR-030): o total de impactados antes de publicar e o "aceita por X" de cada versão. */
final class Acceptors
{
    /** Pessoas (distintas) que aceitaram alguma versão deste documento antes de `$except`: são as avisadas. */
    public function earlier(TermDocument $document, ?TermVersion $except = null): Builder
    {
        return DB::table('term_acceptances')
            ->select('account_type', 'account_id')
            ->distinct()
            ->where('document_id', $document->id)
            ->when($except !== null, fn ($query) => $query->where('version_id', '!=', $except->id));
    }

    public function countEarlier(TermDocument $document, ?TermVersion $except = null): int
    {
        return DB::query()->fromSub($this->earlier($document, $except), 'people')->count();
    }

    public function countOf(TermVersion $version): int
    {
        return TermAcceptance::query()->where('version_id', $version->id)->count();
    }
}
