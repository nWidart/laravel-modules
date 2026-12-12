<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Route;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Tests\BaseTestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Spatie\Snapshots\MatchesSnapshots;

class RouteProviderMakeCommandTest extends BaseTestCase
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

    /**
     * Whether the next application registers the application route provider, as withRouting() does.
     */
    private bool $withApplicationRoutes = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->finder = $this->app['files'];
        $this->createModule();
        $this->modulePath = $this->getModuleAppPath();
    }

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        if ($this->withApplicationRoutes) {
            $app->booting(fn () => $app->register(RouteServiceProvider::class, force: true));
        }
    }

    protected function tearDown(): void
    {
        $this->app[RepositoryInterface::class]->delete('Blog');
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_the_generated_provider_loads_module_routes_without_reloading_application_routes(): void
    {
        require_once $this->modulePath.'/Providers/RouteServiceProvider.php';

        $appRouteLoads = 0;
        RouteServiceProvider::loadRoutesUsing(function () use (&$appRouteLoads) {
            $appRouteLoads++;
        });

        $this->app->register(\Modules\Blog\Providers\RouteServiceProvider::class);

        $routes = $this->app['router']->getRoutes();
        $this->assertSame('blogs', $routes->getByName('blog.index')->uri());
        $this->assertSame('api/v1/blogs', $routes->getByName('api.blog.index')->uri());
        $this->assertSame(0, $appRouteLoads);
    }

    #[RunInSeparateProcess]
    public function test_application_routes_keep_precedence_over_module_routes(): void
    {
        $modulePath = $this->app['modules']->find('Blog')->getPath();
        $this->finder->put($modulePath.'/routes/web.php', <<<'PHP'
            <?php

            use Illuminate\Support\Facades\Route;

            Route::get('blogs/{blog}', fn () => 'module');
            PHP);
        $psr4 = json_decode($this->finder->get($modulePath.'/composer.json'), true)['autoload']['psr-4'];
        spl_autoload_register(function (string $class) use ($psr4, $modulePath) {
            foreach ($psr4 as $prefix => $directory) {
                $file = $modulePath.'/'.rtrim($directory, '/').'/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

                if (str_starts_with($class, $prefix) && is_file($file)) {
                    require $file;

                    return;
                }
            }
        });

        // Boot a new application the way withRouting() does: the module providers register
        // with the package, and the application route provider registers when the app boots.
        RouteServiceProvider::loadRoutesUsing(fn () => Route::get('blogs/special', fn () => 'application'));
        $this->withApplicationRoutes = true;
        $this->refreshApplication();

        $this->withoutMiddleware();
        $this->get('blogs/special')->assertContent('application');
        $this->get('blogs/first')->assertContent('module');
    }

    #[RunInSeparateProcess]
    public function test_the_generated_provider_loads_no_routes_when_routes_are_cached(): void
    {
        require_once $this->modulePath.'/Providers/RouteServiceProvider.php';
        $this->app->instance('routes.cached', true);

        $this->app->register(\Modules\Blog\Providers\RouteServiceProvider::class);

        $this->assertNull($this->app['router']->getRoutes()->getByName('blog.index'));
    }

    public function test_it_generates_a_new_service_provider_class()
    {
        $path = $this->modulePath.'/Providers/RouteServiceProvider.php';
        $this->finder->delete($path);
        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);

        $this->assertTrue(is_file($path));
        $this->assertSame(0, $code);
    }

    public function test_it_generated_correct_file_with_content()
    {
        $path = $this->modulePath.'/Providers/RouteServiceProvider.php';
        $this->finder->delete($path);
        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);

        $file = $this->finder->get($path);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace()
    {
        $this->app['config']->set('modules.paths.generator.provider.path', 'SuperProviders');

        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);

        $file = $this->finder->get($this->getModuleBasePath().'/SuperProviders/RouteServiceProvider.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace_specific()
    {
        $this->app['config']->set('modules.paths.generator.provider.namespace', 'SuperProviders');

        $path = $this->modulePath.'/Providers/RouteServiceProvider.php';
        $this->finder->delete($path);
        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);

        $file = $this->finder->get($path);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_overwrite_route_file_names()
    {
        $this->app['config']->set('modules.stubs.files.routes/web', 'SuperRoutes/web.php');
        $this->app['config']->set('modules.stubs.files.routes/api', 'SuperRoutes/api.php');

        $code = $this->artisan('module:route-provider', ['module' => 'Blog', '--force' => true]);

        $file = $this->finder->get($this->modulePath.'/Providers/RouteServiceProvider.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_overwrite_file(): void
    {
        $this->artisan('module:route-provider', ['module' => 'Blog']);
        $this->app['config']->set('modules.stubs.files.routes/web', 'SuperRoutes/web.php');

        $code = $this->artisan('module:route-provider', ['module' => 'Blog', '--force' => true]);
        $file = $this->finder->get($this->modulePath.'/Providers/RouteServiceProvider.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_custom_controller_namespace(): void
    {
        $this->app['config']->set('modules.paths.generator.controller.path', 'Base/Http/Controllers');
        $this->app['config']->set('modules.paths.generator.provider.path', 'Base/Providers');

        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);
        $file = $this->finder->get($this->getModuleBasePath().'/Base/Providers/RouteServiceProvider.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_does_not_map_web_routes_when_the_web_routes_stub_is_removed(): void
    {
        $this->removeStubFiles('routes/web');

        $file = $this->generateRouteProvider();

        $this->assertStringNotContainsString('mapWebRoutes', $file);
        $this->assertStringContainsString('$this->mapApiRoutes();', $file);
        $this->assertMatchesSnapshot($file);
    }

    public function test_it_does_not_map_api_routes_when_the_api_routes_stub_is_removed(): void
    {
        $this->removeStubFiles('routes/api');

        $file = $this->generateRouteProvider();

        $this->assertStringNotContainsString('mapApiRoutes', $file);
        $this->assertStringContainsString('$this->mapWebRoutes();', $file);
        $this->assertMatchesSnapshot($file);
    }

    public function test_it_maps_no_routes_when_both_routes_stubs_are_removed(): void
    {
        $this->removeStubFiles('routes/web', 'routes/api');

        $file = $this->generateRouteProvider();

        $this->assertStringNotContainsString('mapWebRoutes', $file);
        $this->assertStringNotContainsString('mapApiRoutes', $file);
        $this->assertMatchesSnapshot($file);
    }

    public function test_it_maps_no_routes_when_the_stub_files_config_is_null(): void
    {
        $this->app['config']->set('modules.stubs.files', null);

        $file = $this->generateRouteProvider();

        $this->assertStringNotContainsString('mapWebRoutes', $file);
        $this->assertStringNotContainsString('mapApiRoutes', $file);
    }

    public function test_it_maps_no_routes_when_routes_generation_is_disabled(): void
    {
        $this->app['config']->set('modules.paths.generator.routes.generate', false);

        $file = $this->generateRouteProvider();

        $this->assertStringNotContainsString('mapWebRoutes', $file);
        $this->assertStringNotContainsString('mapApiRoutes', $file);
    }

    private function removeStubFiles(string ...$stubs): void
    {
        $files = $this->app['config']->get('modules.stubs.files');

        foreach ($stubs as $stub) {
            unset($files[$stub]);
        }

        $this->app['config']->set('modules.stubs.files', $files);
    }

    /**
     * Generate the provider, check that it is valid and cleanly formatted PHP, and return it.
     */
    private function generateRouteProvider(): string
    {
        $path = $this->modulePath.'/Providers/RouteServiceProvider.php';

        $code = $this->artisan('module:route-provider', ['module' => 'Blog', '--force' => true]);

        $this->assertSame(0, $code);

        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($path).' 2>&1', $output, $lint);
        $this->assertSame(0, $lint, implode("\n", $output));

        $file = $this->finder->get($path);

        $this->assertStringNotContainsString('%%', $file);
        $this->assertStringNotContainsString("\n\n\n", $file);
        $this->assertDoesNotMatchRegularExpression('/[ \t]+$/m', $file);

        return $file;
    }
}
