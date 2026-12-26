<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Tests\BaseTestCase;
use Spatie\Snapshots\MatchesSnapshots;

class MiddlewareMakeCommandTest extends BaseTestCase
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

    public function test_it_generates_a_new_middleware_class(): void
    {
        $code = $this->artisan('module:make-middleware', ['name' => 'SomeMiddleware', 'module' => 'Blog']);

        $this->assertTrue(is_file($this->modulePath.'/Http/Middleware/SomeMiddleware.php'));
        $this->assertSame(0, $code);
    }

    public function test_it_generated_correct_file_with_content(): void
    {
        $code = $this->artisan('module:make-middleware', ['name' => 'SomeMiddleware', 'module' => 'Blog']);

        $file = $this->finder->get($this->modulePath.'/Http/Middleware/SomeMiddleware.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_an_inertia_middleware(): void
    {
        $code = $this->artisan('module:make-middleware', ['name' => 'HandleInertiaRequests', 'module' => 'Blog', '--inertia' => true]);

        $file = $this->finder->get($this->modulePath.'/Http/Middleware/HandleInertiaRequests.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_the_inertia_middleware_links_the_inertia_v3_docs(): void
    {
        $this->artisan('module:make-middleware', ['name' => 'HandleInertiaRequests', 'module' => 'Blog', '--inertia' => true]);

        $file = $this->finder->get($this->modulePath.'/Http/Middleware/HandleInertiaRequests.php');

        preg_match_all('#@see (https://inertiajs\.com/\S*)#', $file, $matches);

        $this->assertSame([
            'https://inertiajs.com/docs/v3/installation/server-side-setup',
            'https://inertiajs.com/docs/v3/advanced/asset-versioning',
            'https://inertiajs.com/docs/v3/data-props/shared-data',
        ], $matches[1]);
    }

    public function test_it_can_change_the_default_namespace(): void
    {
        $this->app['config']->set('modules.paths.generator.filter.path', 'Middleware');

        $code = $this->artisan('module:make-middleware', ['name' => 'SomeMiddleware', 'module' => 'Blog']);

        $file = $this->finder->get($this->getModuleBasePath().'/Middleware/SomeMiddleware.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_can_change_the_default_namespace_specific(): void
    {
        $this->app['config']->set('modules.paths.generator.filter.namespace', 'Middleware');

        $code = $this->artisan('module:make-middleware', ['name' => 'SomeMiddleware', 'module' => 'Blog']);

        $file = $this->finder->get($this->modulePath.'/Http/Middleware/SomeMiddleware.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_returns_an_error_when_the_middleware_already_exists(): void
    {
        $this->artisan('module:make-middleware', ['name' => 'SomeMiddleware', 'module' => 'Blog']);
        $code = $this->artisan('module:make-middleware', ['name' => 'SomeMiddleware', 'module' => 'Blog']);

        $this->assertStringContainsString('already exists', Artisan::output());
        $this->assertSame(E_ERROR, $code);
    }
}
