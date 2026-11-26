<?php

declare(strict_types=1);

namespace App\Support\Architecture;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Fronteiras dos módulos (docs/ARQUITETURA.md, ADR-016; base: seadv2), verificadas pelos `use` e nomes qualificados de cada arquivo:
 * - um módulo só usa de outro as pastas públicas `Ports` e `Events`;
 * - código em App\Domain não usa App\Http nem App\Infrastructure (fala com adaptadores por interface).
 * App\Domain\Shared é o núcleo comum e pode ser usado por todos.
 * Exceção: o arquivo do módulo (`<Modulo>/<Modulo>Module.php`) pode citar App\Infrastructure, porque é ali que a porta
 * é ligada ao adaptador (montagem, não regra de domínio).
 */
final class ModuleBoundaryChecker
{
    public const PUBLIC_FOLDERS = ['Ports', 'Events'];

    public const FORBIDDEN_FOR_DOMAIN = ['App\\Http\\', 'App\\Infrastructure\\'];

    /**
     * @param  string  $domainPath  pasta que contém os módulos (app/Domain)
     * @param  string  $namespace  namespace dessa pasta (App\Domain)
     * @return list<string> violações, legíveis
     */
    public function check(string $domainPath, string $namespace = 'App\\Domain'): array
    {
        $violations = [];

        foreach ($this->phpFiles($domainPath) as $file) {
            $relative = substr($file, strlen(rtrim($domainPath, '/')) + 1);
            $module = explode('/', $relative)[0];

            $isManifest = $relative === "{$module}/{$module}Module.php";

            foreach ($this->referencedClasses($file) as $class) {
                foreach (self::FORBIDDEN_FOR_DOMAIN as $forbidden) {
                    if (str_starts_with($class, $forbidden) && ! ($isManifest && $forbidden === 'App\\Infrastructure\\')) {
                        $violations[] = "{$relative}: o domínio não pode usar {$class}";
                    }
                }

                if (! str_starts_with($class, $namespace.'\\')) {
                    continue;
                }

                $parts = explode('\\', substr($class, strlen($namespace) + 1));
                $target = $parts[0];

                if ($target === $module || $target === 'Shared' || count($parts) < 2) {
                    continue;
                }

                if (! in_array($parts[1], self::PUBLIC_FOLDERS, true)) {
                    $violations[] = "{$relative}: {$module} usa {$class}, interno de {$target} (só Ports e Events são públicos)";
                }
            }
        }

        return $violations;
    }

    /** @return list<string> */
    private function phpFiles(string $path): array
    {
        $files = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /** @return list<string> classes citadas em `use` e em nomes totalmente qualificados */
    private function referencedClasses(string $file): array
    {
        $classes = [];
        $tokens = token_get_all((string) file_get_contents($file));
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (! is_array($token)) {
                continue;
            }

            if ($token[0] === T_USE) {
                // `use A\B\C;`, `use A\B\{C, D};` e `use A\B\C as D;` (ignora `use` de closure e de trait no corpo da classe)
                $buffer = '';
                for ($j = $i + 1; $j < $count && $tokens[$j] !== ';' && $tokens[$j] !== '('; $j++) {
                    $buffer .= is_array($tokens[$j]) ? $tokens[$j][1] : $tokens[$j];
                }
                foreach ($this->expandUse($buffer) as $class) {
                    $classes[] = $class;
                }
            } elseif ($token[0] === T_NAME_FULLY_QUALIFIED) {
                $classes[] = ltrim($token[1], '\\');
            }
        }

        return array_values(array_unique($classes));
    }

    /** @return list<string> */
    private function expandUse(string $statement): array
    {
        $statement = trim(preg_replace('/^\s*(function|const)\s+/', '', $statement) ?? '');

        if (preg_match('/^(.*)\\\\\{(.*)\}$/s', $statement, $m) === 1) {
            return array_map(
                fn (string $item) => trim($m[1]).'\\'.trim(preg_split('/\s+as\s+/i', trim($item))[0]),
                array_filter(explode(',', $m[2]), fn (string $s) => trim($s) !== ''),
            );
        }

        return array_map(
            fn (string $item) => ltrim(trim(preg_split('/\s+as\s+/i', trim($item))[0]), '\\'),
            array_filter(explode(',', $statement), fn (string $s) => trim($s) !== ''),
        );
    }
}
