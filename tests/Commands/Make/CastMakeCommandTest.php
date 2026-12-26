<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Filesystem\Filesystem;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Tests\BaseTestCase;
use Spatie\Snapshots\MatchesSnapshots;

class CastMakeCommandTest extends BaseTestCase
{
    use MatchesSnapshots;

    /**
     * @var Filesystem
     */
    private $finder;

    /**
     * @var string
     */
    private $modulePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->finder = $this->app['files'];
        $this->createModule();
        $this->modulePath = $this->getModuleAppPath();

    }

    protected function tearDown(): void
    {
        $this->app[RepositoryInterface::class]->delete('Blog');
        parent::tearDown();
    }

    public function test_it_generates_a_new_cast_class(): void
    {
        $code = $this->artisan('module:make-cast', ['name' => 'MyCast', 'module' => 'Blog']);

        $this->assertTrue(is_file($this->modulePath.'/Casts/MyCast.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_a_new_cast_class_can_override_with_force_option(): void
    {
        $this->artisan('module:make-cast', ['name' => 'MyCast', 'module' => 'Blog']);
        $code = $this->artisan('module:make-cast', ['name' => 'MyCast', 'module' => 'Blog', '--force' => true]);

        $this->assertTrue(is_file($this->modulePath.'/Casts/MyCast.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_generated_correct_file_with_content(): void
    {
        $code = $this->artisan('module:make-cast', ['name' => 'MyCast', 'module' => 'Blog']);

        $file = $this->finder->get($this->modulePath.'/Casts/MyCast.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_generate_a_cast_in_sub_namespace_in_correct_folder(): void
    {
        $code = $this->artisan('module:make-cast', ['name' => 'Api\\MyCast', 'module' => 'Blog']);

        $this->assertTrue(is_file($this->modulePath.'/Casts/Api/MyCast.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_can_generate_a_cast_in_sub_namespace_with_correct_generated_file(): void
    {
        $code = $this->artisan('module:make-cast', ['name' => 'Api\\MyCast', 'module' => 'Blog']);

        $file = $this->finder->get($this->modulePath.'/Casts/Api/MyCast.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace(): void
    {
        $this->app['config']->set('modules.paths.generator.casts.path', 'app/Domain/Casts');

        $code = $this->artisan('module:make-cast', ['name' => 'MyCast', 'module' => 'Blog']);

        $file = $this->finder->get($this->getModuleBasePath().'/app/Domain/Casts/MyCast.php');

        $this->assertStringContainsString('namespace Modules\\Blog\\Domain\\Casts;', $file);
        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace_specific(): void
    {
        $this->app['config']->set('modules.paths.generator.casts.namespace', 'Support\\Casts');

        $code = $this->artisan('module:make-cast', ['name' => 'MyCast', 'module' => 'Blog']);

        $file = $this->finder->get($this->modulePath.'/Casts/MyCast.php');

        $this->assertStringContainsString('namespace Modules\\Blog\\Support\\Casts;', $file);
        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_derives_the_namespace_from_a_path_in_a_custom_app_folder(): void
    {
        $this->app['config']->set('modules.paths.app_folder', 'src/');
        $this->app['config']->set('modules.paths.generator.casts.path', 'src/Domain/Casts');

        $code = $this->artisan('module:make-cast', ['name' => 'MyCast', 'module' => 'Blog']);

        $file = $this->finder->get($this->getModuleBasePath().'/src/Domain/Casts/MyCast.php');

        $this->assertStringContainsString('namespace Modules\\Blog\\Domain\\Casts;', $file);
        $this->assertSame(0, $code);
    }
}
