<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Filesystem\Filesystem;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Tests\BaseTestCase;
use Spatie\Snapshots\MatchesSnapshots;

final class HelperMakeCommandTest extends BaseTestCase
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

    public function test_it_generates_a_new_helper_class()
    {
        $code = $this->artisan('module:make-helper', ['name' => 'MyHelper', 'module' => 'Blog']);

        $this->assertTrue(is_file($this->modulePath.'/Helpers/MyHelper.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_a_new_helper_class_can_override_with_force_option()
    {
        $this->artisan('module:make-helper', ['name' => 'MyHelper', 'module' => 'Blog']);
        $code = $this->artisan('module:make-helper', ['name' => 'MyHelper', 'module' => 'Blog', '--force' => true]);

        $this->assertTrue(is_file($this->modulePath.'/Helpers/MyHelper.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_a_new_helper_class_can_use_invoke_option()
    {
        $code = $this->artisan('module:make-helper', ['name' => 'MyHelper', 'module' => 'Blog', '--invokable' => true]);

        $this->assertTrue(is_file($this->modulePath.'/Helpers/MyHelper.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_generated_correct_file_with_content()
    {
        $code = $this->artisan('module:make-helper', ['name' => 'MyHelper', 'module' => 'Blog']);

        $file = $this->finder->get($this->modulePath.'/Helpers/MyHelper.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_generate_a_helper_in_sub_namespace_in_correct_folder()
    {
        $code = $this->artisan('module:make-helper', ['name' => 'Api\\MyHelper', 'module' => 'Blog']);

        $this->assertTrue(is_file($this->modulePath.'/Helpers/Api/MyHelper.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_can_generate_a_helper_in_sub_namespace_with_correct_generated_file()
    {
        $code = $this->artisan('module:make-helper', ['name' => 'Api\\MyHelper', 'module' => 'Blog']);

        $file = $this->finder->get($this->modulePath.'/Helpers/Api/MyHelper.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace()
    {
        $this->app['config']->set('modules.paths.generator.helpers.path', 'app/Domain/Helpers');

        $code = $this->artisan('module:make-helper', ['name' => 'MyHelper', 'module' => 'Blog']);

        $file = $this->finder->get($this->getModuleBasePath().'/app/Domain/Helpers/MyHelper.php');

        $this->assertStringContainsString('namespace Modules\\Blog\\Domain\\Helpers;', $file);
        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace_specific()
    {
        $this->app['config']->set('modules.paths.generator.helpers.namespace', 'Support\\Helpers');

        $code = $this->artisan('module:make-helper', ['name' => 'MyHelper', 'module' => 'Blog']);

        $file = $this->finder->get($this->modulePath.'/Helpers/MyHelper.php');

        $this->assertStringContainsString('namespace Modules\\Blog\\Support\\Helpers;', $file);
        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_derives_the_namespace_from_a_path_in_a_custom_app_folder()
    {
        $this->app['config']->set('modules.paths.app_folder', 'src/');
        $this->app['config']->set('modules.paths.generator.helpers.path', 'src/Domain/Helpers');

        $code = $this->artisan('module:make-helper', ['name' => 'MyHelper', 'module' => 'Blog']);

        $file = $this->finder->get($this->getModuleBasePath().'/src/Domain/Helpers/MyHelper.php');

        $this->assertStringContainsString('namespace Modules\\Blog\\Domain\\Helpers;', $file);
        $this->assertSame(0, $code);
    }
}
