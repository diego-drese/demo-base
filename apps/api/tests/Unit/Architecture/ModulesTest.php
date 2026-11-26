<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use App\Support\Modules\ModuleRegistry;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

/** Módulos de domínio (ADR-016): carregados de config/modules.php e criados pelo make:module no padrão. */
final class ModulesTest extends TestCase
{
    private const string NAME = 'ZzTestShop';

    private string $config = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->config = (string) file_get_contents(config_path('modules.php'));
    }

    protected function tearDown(): void
    {
        $files = new Filesystem;
        $files->deleteDirectory(app_path('Domain/'.self::NAME));
        $files->deleteDirectory(database_path('migrations/zz_test_shop'));
        $files->deleteDirectory(base_path('tests/Feature/'.self::NAME));
        $files->delete(base_path('routes/modules/zz_test_shop.php'));
        file_put_contents(config_path('modules.php'), $this->config);
        parent::tearDown();
    }

    public function test_every_module_in_the_config_is_registered_with_its_routes(): void
    {
        $this->assertArrayHasKey('System', app(ModuleRegistry::class)->all());
        $this->assertTrue(app('router')->has('system.show'));
    }

    public function test_make_module_creates_the_skeleton_and_registers_it(): void
    {
        $this->artisan('make:module', ['name' => self::NAME])->assertSuccessful();

        foreach (['Actions', 'Data', 'Enums', 'Events', 'Exceptions', 'Listeners', 'Models', 'Ports'] as $folder) {
            $this->assertDirectoryExists(app_path('Domain/'.self::NAME.'/'.$folder));
        }
        $this->assertFileExists(app_path('Domain/'.self::NAME.'/'.self::NAME.'Module.php'));
        $this->assertDirectoryExists(database_path('migrations/zz_test_shop'));
        $this->assertFileExists(base_path('routes/modules/zz_test_shop.php'));
        $config = (string) file_get_contents(config_path('modules.php'));
        $this->assertStringContainsString('use App\\Domain\\'.self::NAME.'\\'.self::NAME.'Module;', $config);
        $this->assertStringContainsString('    '.self::NAME.'Module::class,', $config);

        $this->artisan('make:module', ['name' => self::NAME])->assertFailed();
    }
}
