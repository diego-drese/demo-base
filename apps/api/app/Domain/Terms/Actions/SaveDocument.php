<?php

declare(strict_types=1);

namespace App\Domain\Terms\Actions;

use App\Domain\Terms\CurrentTerms;
use App\Domain\Terms\Enums\Audience;
use App\Domain\Terms\Models\TermDocument;
use App\Domain\Terms\Models\TermVersion;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cadastrar e alterar um documento da central (ADR-030): nome, endereço público, para qual front vale e se o aceite é
 * obrigatório. O texto não fica aqui: fica no rascunho (SaveDraft). Documento novo já nasce com um rascunho vazio.
 */
final class SaveDocument
{
    /**
     * @param  array<string, mixed>  $data  já validado pela tela
     */
    public function __invoke(?TermDocument $document, array $data): TermDocument
    {
        $name = trim((string) $data['name']);
        $slug = Str::slug(trim((string) ($data['slug'] ?? '')) ?: $name);
        if ($slug === '') {
            throw new DomainException('Informe o endereço público (só letras, números e hífen).');
        }
        if ($document !== null && $document->published() && $slug !== $document->slug) {
            throw new DomainException('O endereço público não muda depois de publicado: os links que já circulam quebrariam.');
        }
        $taken = TermDocument::query()->where('slug', $slug)->when($document !== null, fn ($query) => $query->whereKeyNot($document->id))->exists();
        if ($taken) {
            throw new DomainException('Já existe um documento com este endereço.');
        }

        return DB::transaction(function () use ($document, $data, $name, $slug): TermDocument {
            $new = $document === null;
            $document ??= new TermDocument;
            $document->fill([
                'name' => $name,
                'slug' => $slug,
                'audience' => Audience::from((string) $data['audience']),
                'mandatory' => (bool) ($data['mandatory'] ?? false),
                'description' => ($data['description'] ?? null) ? trim((string) $data['description']) : null,
            ])->save();

            if ($new) {
                TermVersion::query()->create(['document_id' => $document->id, 'body' => '<h2>'.e($name).'</h2><p>Escreva aqui o texto.</p>']);
            }
            CurrentTerms::forget();

            return $document;
        });
    }
}
