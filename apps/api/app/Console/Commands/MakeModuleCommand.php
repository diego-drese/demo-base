<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Esqueleto de um módulo de domínio (ADR-016; base: make:module do seadv2): pastas, a classe do módulo, a pasta de
 * migrations, o arquivo de rotas, a pasta de testes e a linha em config/modules.php.
 */
#[Signature('make:module {name : Nome do módulo em PascalCase, no plural do que ele cuida (ex.: Contacts)}')]
#[Description('Cria um módulo de domínio (app/Domain/<Nome>) no padrão da casca e o registra em config/modules.php')]
final class MakeModuleCommand extends Command
{
    private const array FOLDERS = ['Actions', 'Data', 'Enums', 'Events', 'Exceptions', 'Listeners', 'Models', 'Ports'];

    public function handle(Filesystem $files): int
    {
        $name = Str::studly((string) $this->argument('name'));
        $slug = Str::snake($name);
        $base = app_path("Domain/{$name}");

        if ($files->exists($base)) {
            $this->error("O módulo {$name} já existe.");

            return self::FAILURE;
        }

        foreach (self::FOLDERS as $folder) {
            $files->ensureDirectoryExists("{$base}/{$folder}");
            $files->put("{$base}/{$folder}/.gitkeep", '');
        }

        $files->put("{$base}/{$name}Module.php", $this->moduleStub($name));
        $files->ensureDirectoryExists(database_path("migrations/{$slug}"));
        $files->put(database_path("migrations/{$slug}/.gitkeep"), '');
        $files->ensureDirectoryExists(base_path('routes/modules'));
        $files->put(base_path("routes/modules/{$slug}.php"), $this->routesStub($name));
        $files->ensureDirectoryExists(base_path("tests/Feature/{$name}"));
        $files->put(base_path("tests/Feature/{$name}/.gitkeep"), '');

        $this->registerInConfig($files, "App\\Domain\\{$name}\\{$name}Module", "{$name}Module");

        $this->info("Módulo {$name} criado: app/Domain/{$name}, database/migrations/{$slug}, routes/modules/{$slug}.php, tests/Feature/{$name}.");

        return self::SUCCESS;
    }

    /** Acrescenta `use <classe>;` e `<Curta>::class,` em config/modules.php, no formato que o Pint mantém. */
    private function registerInConfig(Filesystem $files, string $class, string $short): void
    {
        $path = config_path('modules.php');
        $content = $files->get($path);

        if (str_contains($content, "use {$class};")) {
            return;
        }

        preg_match_all('/^use [^;]+;\n/m', $content, $uses);
        $block = array_values(array_unique([...$uses[0], "use {$class};\n"]));
        sort($block, SORT_STRING | SORT_FLAG_CASE);
        $content = (string) preg_replace('/^use [^;]+;\n/m', '', $content);
        $content = (string) preg_replace('/^(declare\(strict_types=1\);\n\n)/m', '$1'.implode('', $block), $content, 1);
        $content = (string) preg_replace('/\];\s*$/', "    {$short}::class,\n];\n", $content, 1);

        $files->put($path, $content);
    }

    private function moduleStub(string $name): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\\Domain\\{$name};

        use App\\Support\\Modules\\Module;

        /**
         * Módulo {$name}: dono das regras, models e tabelas de … (descreva em uma linha).
         *
         * Nasce DESLIGADO no servidor do cliente (ADR-037): libere em Plataforma → Módulos na entrega. No dev, nasce ligado.
         */
        final class {$name}Module extends Module
        {
            public function name(): string
            {
                return '{$name}';
            }

            /** O nome que aparece em Plataforma → Módulos. */
            public function label(): string
            {
                return '{$name}';
            }

            /** O que o módulo entrega, em uma linha. */
            public function description(): string
            {
                return '';
            }
        }

        PHP;
    }

    private function routesStub(string $name): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        use Illuminate\\Support\\Facades\\Route;

        // Rotas do módulo {$name}, montadas em /api/v1 pelo ModulesServiceProvider. Controllers em
        // app/Http/Controllers/Api/V1/{$name}; eles só validam e chamam as Actions de app/Domain/{$name}.
        // Telas de lista/cadastro NÃO precisam de rota: são Resources (app/Http/Panel/Resources/{$name}).

        PHP;
    }
}
