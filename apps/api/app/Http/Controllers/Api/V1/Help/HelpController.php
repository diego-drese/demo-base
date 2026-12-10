<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Help;

use App\Domain\System\Ports\Branding;
use App\Http\Controllers\Api\V1\Identity\AccountType;
use App\Support\Cache\AppCache;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * A ajuda dentro do sistema (ADR-032; base: travacerca/rodaro): a ajuda curta de cada tela (o "?" do cabeçalho) e o
 * manual (/ajuda). Equipe em /api/v1/help, portal em /api/v1/portal/help; cada app tem os seus textos
 * (resources/manual/web, resources/manual/portal). O texto é nosso (Markdown da equipe, nunca de usuário): mesmo assim
 * sai sem HTML cru e sem link perigoso.
 */
final class HelpController
{
    public function screen(Request $request, string $key): JsonResponse
    {
        abort_unless(preg_match('/^[a-z0-9-]+$/', $key) === 1 && self::available($key), 404);
        $file = self::folder($request).'/telas/'.$key.'.md';
        abort_unless(is_file($file), 404, 'Esta tela ainda não tem ajuda.');

        return response()->json(['data' => ['html' => self::html($file)]]);
    }

    public function manual(Request $request, ?string $page = null): JsonResponse
    {
        $pages = array_filter((array) config('help.pages.'.self::app($request)), static fn (string $key): bool => self::available($key), ARRAY_FILTER_USE_KEY);
        $page ??= (string) array_key_first($pages);
        abort_unless(array_key_exists($page, $pages) && preg_match('/^[a-z0-9-]+$/', $page) === 1, 404, 'Página não encontrada.');

        return response()->json(['data' => [
            'pages' => array_map(static fn (string $key, string $title) => ['key' => $key, 'title' => $title], array_keys($pages), $pages),
            'current' => $page,
            'html' => self::html(self::folder($request).'/'.$page.'.md'),
        ]]);
    }

    /** A página ou tela é de um módulo desligado (ADR-037)? Então o texto some. */
    private static function available(string $key): bool
    {
        $switch = app(ModuleSwitch::class);
        $module = config('help.modules.'.$key);
        if (is_string($module) && ! $switch->enabled($module)) {
            return false;
        }
        foreach ((array) config('screens.resources') as $class) {
            if ($class::key() === $key && $class::module() !== null && ! $switch->enabled($class::module())) {
                return false;
            }
        }

        return true;
    }

    public static function app(Request $request): string
    {
        return AccountType::of($request) === 'portal_user' ? 'portal' : 'web';
    }

    private static function folder(Request $request): string
    {
        return resource_path('manual/'.self::app($request));
    }

    /**
     * O Markdown do arquivo já convertido, do cache (grupo "ajuda", ADR-035). A chave leva a data do arquivo e o nome do
     * produto: texto alterado no código ou nome trocado em Aparência entram sozinhos.
     */
    private static function html(string $file): string
    {
        $product = app(Branding::class)->name();

        return AppCache::remember('ajuda', md5($file.'|'.filemtime($file).'|'.$product), static fn (): string => self::render((string) file_get_contents($file), $product));
    }

    private static function render(string $markdown, string $product): string
    {
        $markdown = str_replace('{produto}', $product, $markdown);

        return Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
