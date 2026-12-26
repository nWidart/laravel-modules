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
     * The module route provider the next application registers, with the application route provider.
     *
     * @var class-string|null
     */
    private ?string $moduleRouteProvider = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->finder = $this->app['files'];
        $this->createModule();
        $this->modulePath = $this->getModuleAppPath();
    }

    protected function getPackageProviders($app)
    {
        return [...parent::getPackageProviders($app), ...array_filter([$this->moduleRouteProvider])];
    }

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        if ($this->moduleRouteProvider !== null) {
            $app->booting(fn () => $app->register(RouteServiceProvider::class, force: true));
        }
    }

    protected function tearDown(): void
    {
        $this->app[RepositoryInterface::class]->delete('Blog');
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    public function test_the_generated_provider_loads_only_the_two_index_routes_without_reloading_application_routes(): void
    {
        require_once $this->modulePath.'/Providers/RouteServiceProvider.php';

        $appRouteLoads = 0;
        RouteServiceProvider::loadRoutesUsing(function () use (&$appRouteLoads): void {
            $appRouteLoads++;
        });

        $before = count($this->app['router']->getRoutes());
        $this->app->register(\Modules\Blog\Providers\RouteServiceProvider::class);

        $routes = $this->app['router']->getRoutes();
        $this->assertCount($before + 2, $routes);
        $this->assertSame('blogs', $routes->getByName('blog.index')->uri());
        $this->assertSame('api/v1/blogs', $routes->getByName('api.blog.index')->uri());
        $this->assertSame(0, $appRouteLoads);
    }

    #[RunInSeparateProcess]
    public function test_application_routes_keep_precedence_over_module_routes(): void
    {
        require_once $this->modulePath.'/Providers/RouteServiceProvider.php';
        // Only the route provider loads: the module's other generated classes are not autoloadable here.
        $this->app['modules']->find('Blog')->disable();

        // Boot a new application the way withRouting() does: the module route provider registers
        // with the package, and the application route provider registers when the app boots.
        // The application route GET blogs/special overlaps the module's GET blogs/{blog}.
        $this->finder->append($this->getModuleBasePath().'/routes/web.php', "\nRoute::get('blogs/{blog}', fn () => 'module')->name('blog.show');\n");
        RouteServiceProvider::loadRoutesUsing(fn () => Route::get('blogs/special', fn (): string => 'application'));
        $this->moduleRouteProvider = \Modules\Blog\Providers\RouteServiceProvider::class;
        $this->refreshApplication();

        $this->assertTrue($this->app['router']->has('blog.show'));
        $this->withoutMiddleware();
        $this->get('blogs/special')->assertContent('application');
    }

    #[RunInSeparateProcess]
    public function test_the_generated_provider_loads_no_routes_when_routes_are_cached(): void
    {
        require_once $this->modulePath.'/Providers/RouteServiceProvider.php';
        $this->app->instance('routes.cached', true);

        $this->app->register(\Modules\Blog\Providers\RouteServiceProvider::class);

        $this->assertNull($this->app['router']->getRoutes()->getByName('blog.index'));
    }

    public function test_it_generates_a_new_service_provider_class(): void
    {
        $path = $this->modulePath.'/Providers/RouteServiceProvider.php';
        $this->finder->delete($path);
        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);

        $this->assertTrue(is_file($path));
        $this->assertSame(0, $code);
    }

    public function test_it_generated_correct_file_with_content(): void
    {
        $path = $this->modulePath.'/Providers/RouteServiceProvider.php';
        $this->finder->delete($path);
        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);

        $file = $this->finder->get($path);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace(): void
    {
        $this->app['config']->set('modules.paths.generator.provider.path', 'SuperProviders');

        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);

        $file = $this->finder->get($this->getModuleBasePath().'/SuperProviders/RouteServiceProvider.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace_specific(): void
    {
        $this->app['config']->set('modules.paths.generator.provider.namespace', 'SuperProviders');

        $path = $this->modulePath.'/Providers/RouteServiceProvider.php';
        $this->finder->delete($path);
        $code = $this->artisan('module:route-provider', ['module' => 'Blog']);

        $file = $this->finder->get($path);

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_overwrite_route_file_names(): void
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
