<?php

declare(strict_types=1);

namespace App\Domain\Terms\Actions;

use App\Domain\System\Ports\Branding;
use App\Domain\Terms\Fronts;
use App\Domain\Terms\Models\TermDocument;

/**
 * Cria os rascunhos de exemplo (ADR-030; modelos do prospek em resources/terms) de acordo com os fronts de
 * config/terms.php: um "Termos de uso" por front e uma "Política de privacidade" para todos. Só cria o que falta (pelo
 * endereço público), então pode rodar de novo depois de acrescentar um front. Nada é publicado.
 */
final class SeedDrafts
{
    public function __construct(private readonly SaveDocument $saveDocument, private readonly SaveDraft $saveDraft, private readonly Branding $branding) {}

    /** @return list<string> os endereços criados */
    public function __invoke(): array
    {
        $created = [];
        foreach ((array) config('terms.seed.per_front') as $model) {
            foreach (Fronts::all() as $key => $front) {
                $slug = $model['slug'].'-'.$key;
                if ($this->create($slug, $model['name'].' ('.$front['label'].')', $key, (bool) $model['mandatory'], [$model['file'].'-'.$key, $model['file'].'-'.$front['account'], $model['file']])) {
                    $created[] = $slug;
                }
            }
        }
        foreach ((array) config('terms.seed.all') as $model) {
            if ($this->create($model['slug'], $model['name'], Fronts::everyone(), (bool) $model['mandatory'], [$model['file']])) {
                $created[] = $model['slug'];
            }
        }

        return $created;
    }

    /** @param  list<string>  $files  o primeiro que existir em resources/terms */
    private function create(string $slug, string $name, string $audience, bool $mandatory, array $files): bool
    {
        if (TermDocument::query()->where('slug', $slug)->exists()) {
            return false;
        }
        $path = collect($files)->map(static fn (string $file) => resource_path("terms/{$file}.md"))->first(static fn (string $path) => is_file($path));
        $text = $path === null ? "# {$name}\n\nEscreva aqui o texto." : (string) file_get_contents($path);

        $document = ($this->saveDocument)(null, ['name' => $name, 'slug' => $slug, 'audience' => $audience, 'mandatory' => $mandatory]);
        ($this->saveDraft)($document, str_replace('{produto}', $this->branding->name(), $text), null);

        return true;
    }
}
