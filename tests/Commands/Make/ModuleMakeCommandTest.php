<?php

namespace Nwidart\Modules\Tests\Commands\Make;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Nwidart\Modules\Constants\ModuleEvent;
use Nwidart\Modules\Contracts\ActivatorInterface;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Support\Stub;
use Nwidart\Modules\Tests\BaseTestCase;
use Nwidart\Modules\Tests\Support\Fixtures\QuotedValueReplacement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Spatie\Snapshots\MatchesSnapshots;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Finder\SplFileInfo;

class ModuleMakeCommandTest extends BaseTestCase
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
     * @var ActivatorInterface
     */
    private $activator;

    /**
     * @var RepositoryInterface
     */
    private $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->modulePath = $this->getModuleBasePath();
        $this->finder = $this->app['files'];
        $this->repository = $this->app[RepositoryInterface::class];
        $this->activator = $this->app[ActivatorInterface::class];
    }

    protected function tearDown(): void
    {
        $this->artisan('module:delete', ['--all' => true, '--force' => true]);
        $this->finder->deleteDirectory(base_path('custom-stubs'));

        $this->activator->reset();
        parent::tearDown();
    }

    public function test_it_generates_module(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertDirectoryExists($this->modulePath);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_module_folders(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        foreach (config('modules.paths.generator') as $directory) {
            $this->assertDirectoryExists($this->modulePath.'/'.$directory['path']);
        }
        $this->assertSame(0, $code);
    }

    public function test_it_generates_module_files(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        foreach (config('modules.stubs.files') as $file) {
            $path = base_path('modules/Blog').'/'.$file;
            $this->assertTrue($this->finder->exists($path), "[$file] does not exists");
        }
        $path = base_path('modules/Blog').'/module.json';
        $this->assertTrue($this->finder->exists($path), '[module.json] does not exists');
        $this->assertMatchesSnapshot($this->finder->get($path));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_web_route_file(): void
    {
        $files = $this->app['modules']->config('stubs.files');
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $path = $this->modulePath.'/'.$files['routes/web'];

        $this->assertMatchesSnapshot($this->finder->get($path));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_web_route_file_with_multi_segment_default_namespace(): void
    {
        $this->app['config']->set('modules.namespace', 'Custom\Modules');
        $files = $this->app['modules']->config('stubs.files');
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $path = $this->modulePath.'/'.$files['routes/web'];

        $this->assertMatchesSnapshot($this->finder->get($path));
        $this->assertSame(0, $code);
    }

    /**
     * A fresh app without a starter kit has no login route and no email verification,
     * so the generated web routes must be reachable without authentication.
     */
    #[RunInSeparateProcess]
    public function test_it_generates_web_routes_that_are_reachable_without_authentication(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);
        $this->assertSame(0, $code);

        $routes = $this->finder->get($this->modulePath.'/'.$this->app['modules']->config('stubs.files.routes/web'));
        $this->assertStringNotContainsString('middleware', $routes);
        $this->assertStringNotContainsString('auth', $routes);

        // Load the module as an app would: autoload its classes and register its provider.
        // The Testbench skeleton has no App\Http\Controllers\Controller, which the generated controller extends.
        class_alias(Controller::class, 'App\Http\Controllers\Controller');
        $psr4 = json_decode($this->finder->get($this->modulePath.'/composer.json'), true)['autoload']['psr-4'];
        spl_autoload_register(function (string $class) use ($psr4): void {
            foreach ($psr4 as $prefix => $directory) {
                $file = $this->modulePath.'/'.rtrim($directory, '/').'/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

                if (str_starts_with($class, $prefix) && is_file($file)) {
                    require $file;

                    return;
                }
            }
        });
        $this->app->register('Modules\Blog\Providers\BlogServiceProvider');

        $this->assertFalse($this->app['router']->has('login'));
        // The web middleware group encrypts cookies.
        $this->app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        $this->get('/blogs')
            ->assertOk()
            ->assertSee('Hello World');
    }

    public function test_it_generates_api_route_file(): void
    {
        $files = $this->app['modules']->config('stubs.files');
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $path = $this->modulePath.'/'.$files['routes/api'];

        $this->assertMatchesSnapshot($this->finder->get($path));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_api_route_file_with_multi_segment_default_namespace(): void
    {
        $this->app['config']->set('modules.namespace', 'Custom\Modules');
        $files = $this->app['modules']->config('stubs.files');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $path = $this->modulePath.'/'.$files['routes/api'];

        $this->assertMatchesSnapshot($this->finder->get($path));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_vite_file(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $path = $this->modulePath.'/'.$this->app['modules']->config('stubs.files.vite');

        $this->assertMatchesSnapshot($this->finder->get($path));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_vite_file_that_writes_the_manifest_where_laravel_reads_it(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        // Vite 5+ writes `manifest: true` to .vite/manifest.json; Laravel reads <buildDirectory>/manifest.json.
        $contents = $this->finder->get($this->modulePath.'/'.$this->app['modules']->config('stubs.files.vite'));

        $this->assertStringContainsString("manifest: 'manifest.json',", $contents);
        $this->assertStringNotContainsString('manifest: true', $contents);
    }

    #[DataProvider('moduleHotFileProvider')]
    public function test_it_generates_a_vite_file_and_layout_that_share_a_hot_file_per_module(string $name, string $lowerName): void
    {
        $code = $this->artisan('module:make', ['name' => [$name]]);

        $this->assertSame(0, $code);

        $modulePath = $this->getModuleBasePath($name);

        // The module dev server writes its own hot file, so it does not take over the app's public/hot.
        $vite = $this->finder->get($modulePath.'/'.$this->app['modules']->config('stubs.files.vite'));

        $this->assertStringContainsString("buildDirectory: 'build-{$lowerName}',", $vite);
        $this->assertStringContainsString("hotFile: path.join(appDirectory, 'storage/vite-{$lowerName}.hot'),", $vite);

        // module_vite() in the layout reads that same hot file.
        $layout = $this->finder->get($modulePath.'/'.$this->app['modules']->config('stubs.files.views/master'));

        $this->assertStringContainsString("module_vite('build-{$lowerName}', 'resources/assets/sass/app.scss', storage_path('vite-{$lowerName}.hot'))", $layout);
        $this->assertStringContainsString("module_vite('build-{$lowerName}', 'resources/assets/js/app.js', storage_path('vite-{$lowerName}.hot'))", $layout);
    }

    public static function moduleHotFileProvider(): array
    {
        return [
            'single word' => ['Blog', 'blog'],
            'multi word' => ['ShopCart', 'shopcart'],
        ];
    }

    public function test_it_generates_package_json_with_the_vite_versions_of_a_laravel_app(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        $package = json_decode($this->finder->get($this->modulePath.'/package.json'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('^8.0.0', $package['devDependencies']['vite']);
        $this->assertSame('^3.1', $package['devDependencies']['laravel-vite-plugin']);
    }

    public function test_it_generates_module_resources(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $path = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Providers/EventServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Providers/RouteServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Http/Controllers/BlogController.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleBasePath().'/database/seeders/BlogDatabaseSeeder.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $this->assertSame(0, $code);
    }

    public function test_it_generates_correct_composerjson_file(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $file = $this->finder->get($this->modulePath.'/composer.json');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_module_folder_using_studly_case(): void
    {
        $code = $this->artisan('module:make', ['name' => ['ModuleName']]);

        $this->assertTrue($this->finder->exists(base_path('modules/ModuleName')));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_module_namespace_using_studly_case(): void
    {
        $code = $this->artisan('module:make', ['name' => ['ModuleName']]);

        $file = $this->finder->get($this->getModuleAppPath('ModuleName').'/Providers/ModuleNameServiceProvider.php');

        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_a_plain_module_with_no_resources(): void
    {
        $code = $this->artisan('module:make', ['name' => ['ModuleName'], '--plain' => true]);

        $path = base_path('modules/ModuleName').'/Providers/ModuleNameServiceProvider.php';
        $this->assertFalse($this->finder->exists($path));

        $path = base_path('modules/ModuleName').'/Http/Controllers/ModuleNameController.php';
        $this->assertFalse($this->finder->exists($path));

        $path = base_path('modules/ModuleName').'/Database/Seeders/ModuleNameDatabaseSeeder.php';
        $this->assertFalse($this->finder->exists($path));

        $this->assertSame(0, $code);
    }

    public function test_it_generates_a_plain_module_with_no_files(): void
    {
        $code = $this->artisan('module:make', ['name' => ['ModuleName'], '--plain' => true]);

        foreach (config('modules.stubs.files') as $file) {
            $path = base_path('modules/ModuleName').'/'.$file;
            $this->assertFalse($this->finder->exists($path), "[$file] exists");
        }
        $path = base_path('modules/ModuleName').'/module.json';
        $this->assertTrue($this->finder->exists($path), '[module.json] does not exists');
        $this->assertSame(0, $code);
    }

    public function test_it_generates_plain_module_with_no_service_provider_in_modulejson_file(): void
    {
        $code = $this->artisan('module:make', ['name' => ['ModuleName'], '--plain' => true]);

        $path = base_path('modules/ModuleName').'/module.json';
        $content = json_decode($this->finder->get($path));

        $this->assertCount(0, $content->providers);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_plain_module_with_no_service_provider_when_provider_path_is_custom(): void
    {
        $this->app['config']->set('modules.paths.generator.provider', ['path' => 'app/Base/Providers', 'generate' => true]);

        $code = $this->artisan('module:make', ['name' => ['ModuleName'], '--plain' => true]);

        $path = base_path('modules/ModuleName').'/module.json';
        $content = json_decode($this->finder->get($path));

        $this->assertCount(0, $content->providers);
        $this->assertSame(0, $code);
    }

    public function test_it_outputs_error_when_module_exists(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']]);
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $output = Artisan::output();
        $expected = 'ERROR  Module [Blog] already exists!';

        $this->assertTrue(Str::contains($output, $expected));

        $this->assertSame(E_ERROR, $code);
    }

    public function test_it_does_not_write_over_a_module_folder_with_an_invalid_module_json(): void
    {
        config(['modules.skip_broken_modules' => true]);
        $this->writeModuleFolder('Shop', '{ broken');

        $code = $this->artisan('module:make', ['name' => ['Shop']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('Module [Shop] already exists!', Artisan::output());
        $this->assertSame('{ broken', $this->finder->get(base_path('modules/Shop/module.json')));
        $this->assertSame('kept', $this->finder->get(base_path('modules/Shop/notes.txt')));
    }

    public function test_it_does_not_write_over_a_module_folder_whose_module_json_has_another_name(): void
    {
        $this->writeModuleFolder('Shop', json_encode(['name' => 'Store']));

        $code = $this->artisan('module:make', ['name' => ['Shop']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('Module [Shop] already exists!', Artisan::output());
        $this->assertSame(json_encode(['name' => 'Store']), $this->finder->get(base_path('modules/Shop/module.json')));
    }

    public function test_force_still_generates_a_module_over_a_folder_with_an_invalid_module_json(): void
    {
        config(['modules.skip_broken_modules' => true]);
        $this->writeModuleFolder('Shop', '{ broken');

        $code = $this->artisan('module:make', ['name' => ['Shop'], '--force' => true]);

        $this->assertSame(0, $code);
        $this->assertSame('Shop', json_decode($this->finder->get(base_path('modules/Shop/module.json')), true)['name']);
    }

    public function test_it_still_generates_module_if_it_exists_using_force_flag(): void
    {
        Event::fake();

        $this->artisan('module:make', ['name' => ['Blog']]);
        $code = $this->artisan('module:make', ['name' => ['Blog'], '--force' => true]);
        $this->assertSame(0, $code);

        Event::assertDispatched(sprintf('modules.%s.'.ModuleEvent::DELETING, strtolower('Blog')));
        Event::assertDispatched(sprintf('modules.%s.'.ModuleEvent::DELETED, strtolower('Blog')));
        Event::assertDispatched(sprintf('modules.%s.'.ModuleEvent::CREATED, strtolower('Blog')));
    }

    public function test_it_can_generate_module_with_old_config_format(): void
    {
        // The old format predates paths.app_folder: classes live at the module root.
        $this->app['config']->set('modules.paths.app_folder', '');
        $this->app['config']->set('modules.paths.generator', [
            'assets' => 'Assets',
            'config' => 'Config',
            'command' => 'Console',
            'event' => 'Events',
            'listener' => 'Listeners',
            'migration' => 'Database/Migrations',
            'factory' => 'Database/factories',
            'model' => 'Entities',
            'repository' => 'Repositories',
            'seeder' => 'Database/Seeders',
            'controller' => 'Http/Controllers',
            'filter' => 'Http/Middleware',
            'request' => 'Http/Requests',
            'provider' => 'Providers',
            'lang' => 'Resources/lang',
            'views' => 'Resources/views',
            'policies' => false,
            'rules' => false,
            'test' => 'Tests',
            'jobs' => 'Jobs',
            'emails' => 'Emails',
            'notifications' => 'Notifications',
            'resource' => false,
        ]);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertDirectoryExists($this->modulePath.'/Assets');
        $this->assertDirectoryExists($this->modulePath.'/Emails');
        $this->assertFileDoesNotExist($this->modulePath.'/Rules');
        $this->assertFileDoesNotExist($this->modulePath.'/Policies');
        $this->assertSame(0, $code);
    }

    public function test_it_can_ignore_some_folders_to_generate_with_old_format(): void
    {
        $this->app['config']->set('modules.paths.generator.assets', false);
        $this->app['config']->set('modules.paths.generator.emails', false);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertFileDoesNotExist($this->modulePath.'/Assets');
        $this->assertFileDoesNotExist($this->modulePath.'/Emails');
        $this->assertSame(0, $code);
    }

    public function test_it_can_ignore_some_folders_to_generate_with_new_format(): void
    {
        $this->app['config']->set('modules.paths.generator.assets', ['path' => 'Assets', 'generate' => false]);
        $this->app['config']->set('modules.paths.generator.emails', ['path' => 'app/Emails', 'generate' => false]);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertFileDoesNotExist($this->modulePath.'/Assets');
        $this->assertFileDoesNotExist($this->modulePath.'/app/Emails');
        $this->assertSame(0, $code);
    }

    public function test_it_can_ignore_resource_folders_to_generate(): void
    {
        $this->app['config']->set('modules.paths.generator.seeder', ['path' => 'Database/Seeders', 'generate' => false]
        );
        $this->app['config']->set('modules.paths.generator.provider', ['path' => 'app/Providers', 'generate' => false]);
        $this->app['config']->set('modules.paths.generator.route-provider', ['path' => 'app/Providers', 'generate' => false]
        );
        $this->app['config']->set('modules.paths.generator.event-provider', ['path' => 'app/Providers', 'generate' => false]);
        $this->app['config']->set(
            'modules.paths.generator.controller',
            ['path' => 'app/Http/Controllers', 'generate' => false]
        );

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertFileDoesNotExist($this->modulePath.'/Database/Seeders');
        $this->assertFileDoesNotExist($this->modulePath.'/app/Providers');
        $this->assertFileDoesNotExist($this->modulePath.'/app/Http/Controllers');
        $this->assertSame(0, $code);
    }

    public function test_it_does_not_generate_asset_files_when_assets_generation_is_disabled(): void
    {
        $this->app['config']->set('modules.paths.generator.assets.generate', false);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertDirectoryDoesNotExist($this->modulePath.'/resources/assets');
        $this->assertFileDoesNotExist($this->modulePath.'/resources/assets/js/app.js');
        $this->assertFileDoesNotExist($this->modulePath.'/resources/assets/sass/app.scss');
        $this->assertFileDoesNotExist($this->modulePath.'/vite.config.js');
        $this->assertFileDoesNotExist($this->modulePath.'/package.json');
        $this->assertFileExists($this->modulePath.'/composer.json');
        $this->assertFileExists($this->modulePath.'/module.json');
    }

    public function test_it_does_not_generate_view_files_when_views_generation_is_disabled(): void
    {
        $this->app['config']->set('modules.paths.generator.views.generate', false);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertFileDoesNotExist($this->modulePath.'/resources/views/index.blade.php');
        $this->assertFileDoesNotExist($this->modulePath.'/resources/views/components/layouts/master.blade.php');
    }

    public function test_it_does_not_generate_route_files_when_routes_generation_is_disabled(): void
    {
        $this->app['config']->set('modules.paths.generator.routes.generate', false);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertFileDoesNotExist($this->modulePath.'/routes/web.php');
        $this->assertFileDoesNotExist($this->modulePath.'/routes/api.php');
        $this->assertDirectoryDoesNotExist($this->modulePath.'/routes');

        // The route provider must not load route files that were not written.
        $provider = $this->finder->get($this->getModuleAppPath().'/Providers/RouteServiceProvider.php');
        $this->assertStringNotContainsString('mapWebRoutes', $provider);
        $this->assertStringNotContainsString('mapApiRoutes', $provider);
    }

    public function test_it_does_not_generate_the_config_file_when_config_generation_is_disabled(): void
    {
        $this->app['config']->set('modules.paths.generator.config.generate', false);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertFileDoesNotExist($this->modulePath.'/config/config.php');
        $this->assertDirectoryDoesNotExist($this->modulePath.'/config');
    }

    public function test_it_generates_stub_files_whose_generator_key_is_not_configured(): void
    {
        // A config published before a generator key existed: the stubs it owns are still written.
        $this->app['config']->set('modules.paths.generator', array_diff_key(
            $this->app['config']->get('modules.paths.generator'),
            array_flip(['routes', 'views', 'config', 'assets'])
        ));

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        foreach (config('modules.stubs.files') as $file) {
            $this->assertFileExists($this->modulePath.'/'.$file);
        }

        $this->assertStringContainsString('mapWebRoutes', $this->finder->get($this->getModuleAppPath().'/Providers/RouteServiceProvider.php'));
    }

    public function test_it_generates_a_custom_stub_file_when_every_generator_is_disabled(): void
    {
        $this->finder->ensureDirectoryExists(base_path('custom-stubs/custom'));
        $this->finder->put(base_path('custom-stubs/custom/readme.stub'), '# $STUDLY_NAME$');
        Stub::setBasePath(base_path('custom-stubs'));
        $this->app['config']->set('modules.stubs.files.custom/readme', 'docs/README.md');
        $this->app['config']->set('modules.stubs.replacements.custom/readme', ['STUDLY_NAME']);

        foreach (['routes', 'views', 'config', 'assets'] as $key) {
            $this->app['config']->set("modules.paths.generator.$key.generate", false);
        }

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertSame('# Blog', $this->finder->get($this->modulePath.'/docs/README.md'));
        $this->assertFileExists($this->modulePath.'/composer.json');
    }

    public function test_it_generates_enabled_module(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertTrue($this->repository->isEnabled('Blog'));
        $this->assertSame(0, $code);
    }

    public function test_it_generates_disabled_module_with_disabled_flag(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog'], '--disabled' => true]);

        $this->assertTrue($this->repository->isDisabled('Blog'));
        $this->assertSame(0, $code);
    }

    public function test_it_generes_module_with_new_provider_location(): void
    {
        $this->app['config']->set('modules.paths.generator.provider', ['path' => 'app/Base/Providers', 'generate' => true]);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertDirectoryExists($this->modulePath.'/app/Base/Providers');
        $file = $this->finder->get($this->modulePath.'/module.json');
        $this->assertMatchesSnapshot($file);
        $file = $this->finder->get($this->modulePath.'/composer.json');
        $this->assertMatchesSnapshot($file);
        $this->assertSame(0, $code);
    }

    public function test_it_generates_web_module_with_resources(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog'], '--web' => true]);

        $path = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Http/Controllers/BlogController.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleBasePath().'/database/seeders/BlogDatabaseSeeder.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Providers/RouteServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $this->assertSame(0, $code);
    }

    public function test_it_generates_api_module_with_resources(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog'], '--api' => true]);

        $path = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Http/Controllers/BlogController.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleBasePath().'/database/seeders/BlogDatabaseSeeder.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Providers/RouteServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $this->assertSame(0, $code);
    }

    public function test_it_generates_web_module_with_resources_when_adding_more_than_one_option(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog'], '--api' => true, '--plain' => true]);

        $path = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Http/Controllers/BlogController.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleBasePath().'/database/seeders/BlogDatabaseSeeder.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $path = $this->getModuleAppPath().'/Providers/RouteServiceProvider.php';
        $this->assertTrue($this->finder->exists($path));
        $this->assertMatchesSnapshot($this->finder->get($path));

        $this->assertSame(0, $code);
    }

    /**
     * @param  array<string, bool>  $options
     */
    #[DataProvider('typeOptionsCombinedWithWeb')]
    public function test_the_web_option_wins_over_the_other_type_options(array $options): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog'], '--web' => true] + $options);

        $this->assertSame(0, $code);
        $this->assertTrue($this->finder->exists($this->getModuleAppPath().'/Providers/BlogServiceProvider.php'));
        $this->assertTrue($this->finder->exists($this->getModuleAppPath().'/Providers/RouteServiceProvider.php'));
        $this->assertTrue($this->finder->exists($this->getModuleBasePath().'/database/seeders/BlogDatabaseSeeder.php'));

        $controller = $this->finder->get($this->getModuleAppPath().'/Http/Controllers/BlogController.php');
        $this->assertStringContainsString("return view('blog::index');", $controller);
        $this->assertStringNotContainsString('response()->json', $controller);
    }

    /**
     * @return array<string, array{array<string, bool>}>
     */
    public static function typeOptionsCombinedWithWeb(): array
    {
        return [
            'web and plain' => [['--plain' => true]],
            'web and api' => [['--api' => true]],
            'web, plain and api' => [['--plain' => true, '--api' => true]],
        ];
    }

    public function test_it_generate_module_when_provider_is_enable_and_route_provider_is_enable(): void
    {
        $this->app['config']->set('modules.paths.generator.provider.generate', true);
        $this->app['config']->set('modules.paths.generator.route-provider.generate', true);

        $this->artisan('module:make', ['name' => ['Blog']]);

        $providerPath = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($providerPath));
        $this->assertMatchesSnapshot($this->finder->get($providerPath));

        $RouteProviderPath = $this->getModuleAppPath().'/Providers/RouteServiceProvider.php';
        $this->assertTrue($this->finder->exists($RouteProviderPath));
        $this->assertMatchesSnapshot($this->finder->get($RouteProviderPath));

        $content = $this->finder->get($providerPath);

        $this->assertStringContainsString('RouteServiceProvider::class', $content);
    }

    public function test_it_does_not_map_web_routes_when_the_web_routes_stub_is_removed(): void
    {
        $files = $this->app['config']->get('modules.stubs.files');
        $webRoutes = $files['routes/web'];
        unset($files['routes/web']);
        $this->app['config']->set('modules.stubs.files', $files);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertFileDoesNotExist($this->modulePath.'/'.$webRoutes);
        $this->assertFileExists($this->modulePath.'/'.$files['routes/api']);

        $provider = $this->finder->get($this->getModuleAppPath().'/Providers/RouteServiceProvider.php');

        $this->assertStringNotContainsString('mapWebRoutes', $provider);
        $this->assertStringContainsString('$this->mapApiRoutes();', $provider);
    }

    public function test_it_generate_module_when_provider_is_enable_and_route_provider_is_disable(): void
    {
        $this->app['config']->set('modules.paths.generator.provider.generate', true);
        $this->app['config']->set('modules.paths.generator.route-provider.generate', false);

        $this->artisan('module:make', ['name' => ['Blog']]);

        $providerPath = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($providerPath));
        $this->assertMatchesSnapshot($this->finder->get($providerPath));

        $RouteProviderPath = $this->getModuleAppPath().'/Providers/RouteServiceProvider.php';
        $this->assertTrue(! $this->finder->exists($RouteProviderPath));
        $this->assertTrue($this->finder->exists($this->getModuleAppPath().'/Providers/EventServiceProvider.php'));

        $content = $this->finder->get($providerPath);

        $this->assertStringNotContainsString('RouteServiceProvider::class', $content);
        $this->assertStringContainsString('EventServiceProvider::class', $content);
    }

    #[RunInSeparateProcess]
    public function test_omitting_the_event_provider_is_local_to_one_run_and_keeps_route_registration(): void
    {
        $this->app['config']->set('modules.paths.generator.event-provider.path', 'app/EventProviders');
        $this->assertSame(0, $this->artisan('module:make', [
            'name' => ['Blog', 'Shop'],
            '--without-event-provider' => true,
        ]));

        foreach (['Blog', 'Shop'] as $name) {
            $path = $this->getModuleAppPath($name).'/Providers';
            $this->assertDirectoryDoesNotExist($this->getModuleAppPath($name).'/EventProviders');
            $this->assertFileDoesNotExist($path.'/EventServiceProvider.php');
            $this->assertStringNotContainsString('EventServiceProvider', $this->finder->get("$path/{$name}ServiceProvider.php"));
            require "$path/RouteServiceProvider.php";
            require "$path/{$name}ServiceProvider.php";
            $this->app->register("Modules\\{$name}\\Providers\\{$name}ServiceProvider");
            $this->assertTrue($this->app->providerIsLoaded("Modules\\{$name}\\Providers\\RouteServiceProvider"));
            $this->assertFalse($this->app->providerIsLoaded("Modules\\{$name}\\Providers\\EventServiceProvider"));
        }

        $this->assertSame(0, $this->artisan('module:make', ['name' => ['News']]));
        $news = $this->getModuleAppPath('News').'/Providers';
        $this->assertFileExists($news.'/EventServiceProvider.php');
        $this->assertStringContainsString('EventServiceProvider::class', $this->finder->get($news.'/NewsServiceProvider.php'));
    }

    #[RunInSeparateProcess]
    public function test_a_skipped_provider_can_be_added_later_with_a_custom_listener_mapping(): void
    {
        $this->app['config']->set('modules.paths.generator.route-provider.generate', false);
        $this->assertSame(0, $this->artisan('module:make', ['name' => ['Blog'], '--api' => true, '--without-event-provider' => true]));
        $path = $this->getModuleAppPath().'/Providers';
        $master = $this->finder->get($path.'/BlogServiceProvider.php');
        $this->assertStringContainsString('protected array $providers = [];', $master);
        $this->assertFileDoesNotExist($path.'/EventServiceProvider.php');

        $stub = (new Stub('/event-provider.stub'))->getContents();
        $this->finder->ensureDirectoryExists(base_path('custom-stubs'));
        $this->finder->put(base_path('custom-stubs/event-provider.stub'), str_replace(
            'protected $listen = [];',
            'protected $listen = ["blog.saved" => ["SendNotification"]];',
            $stub
        ));
        Stub::setBasePath(base_path('custom-stubs'));
        $this->assertSame(0, $this->artisan('module:make-event-provider', ['module' => 'Blog']));
        $this->assertSame($master, $this->finder->get($path.'/BlogServiceProvider.php'));

        $this->finder->put($path.'/BlogServiceProvider.php', str_replace('$providers = [];', '$providers = [EventServiceProvider::class];', $master));
        require $path.'/EventServiceProvider.php';
        require $path.'/BlogServiceProvider.php';
        $this->app->register('Modules\Blog\Providers\BlogServiceProvider');
        $this->assertTrue($this->app['events']->hasListeners('blog.saved'));
    }

    public function test_the_event_provider_option_preserves_custom_master_provider_entries(): void
    {
        $this->finder->ensureDirectoryExists(base_path('custom-stubs/scaffold'));
        $this->finder->put(base_path('custom-stubs/scaffold/provider.stub'), <<<'STUB'
            <?php
            namespace $NAMESPACE$;

            class $CLASS$ extends \Nwidart\Modules\Support\ModuleServiceProvider
            {
                // Add EventServiceProvider::class later if needed.
                protected array $providers = [$PROVIDERS$ BillingProvider::class];
            }
            STUB);
        Stub::setBasePath(base_path('custom-stubs'));

        $this->assertSame(0, $this->artisan('module:make', ['name' => ['Blog'], '--without-event-provider' => true]));
        $master = $this->finder->get($this->getModuleAppPath().'/Providers/BlogServiceProvider.php');
        $this->assertStringContainsString('BillingProvider::class', $master);
        $this->assertStringContainsString('RouteServiceProvider::class', $master);
        $this->assertStringNotContainsString('EventServiceProvider::class,', $master);
    }

    public function test_a_hard_coded_event_registration_stops_the_opt_out_before_force_deletes_the_module(): void
    {
        $this->assertSame(0, $this->artisan('module:make', ['name' => ['Blog']]));
        $path = $this->getModuleAppPath().'/Providers/EventServiceProvider.php';
        $this->finder->put($path, 'existing listener mappings');
        $this->finder->ensureDirectoryExists(base_path('custom-stubs/scaffold'));
        $this->finder->put(base_path('custom-stubs/scaffold/provider.stub'), '<?php class $CLASS$ { protected array $providers = [EventServiceProvider::class]; }');
        Stub::setBasePath(base_path('custom-stubs'));

        $this->assertSame(E_ERROR, $this->artisan('module:make', ['name' => ['Blog'], '--force' => true, '--without-event-provider' => true]));
        $this->assertStringContainsString('$PROVIDERS$', Artisan::output());
        $this->assertSame('existing listener mappings', $this->finder->get($path));
    }

    public function test_it_generate_module_when_provider_is_enable_and_event_provider_is_disable(): void
    {
        $this->app['config']->set('modules.paths.generator.provider.generate', true);
        $this->app['config']->set('modules.paths.generator.event-provider', ['path' => 'app/Providers', 'generate' => false]);

        $this->artisan('module:make', ['name' => ['Blog']]);

        $providerPath = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($providerPath));
        $this->assertMatchesSnapshot($this->finder->get($providerPath));

        $this->assertFalse($this->finder->exists($this->getModuleAppPath().'/Providers/EventServiceProvider.php'));
        $this->assertTrue($this->finder->exists($this->getModuleAppPath().'/Providers/RouteServiceProvider.php'));

        $content = $this->finder->get($providerPath);

        $this->assertStringNotContainsString('EventServiceProvider::class', $content);
        $this->assertStringContainsString('RouteServiceProvider::class', $content);
    }

    public function test_it_does_not_generate_the_event_provider_when_its_generate_flag_is_false(): void
    {
        $this->app['config']->set('modules.paths.generator.event-provider.generate', false);

        $this->artisan('module:make', ['name' => ['Blog']]);

        $providerPath = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($providerPath));

        $this->assertFalse($this->finder->exists($this->getModuleAppPath().'/Providers/EventServiceProvider.php'));
        $this->assertTrue($this->finder->exists($this->getModuleAppPath().'/Providers/RouteServiceProvider.php'));

        $content = $this->finder->get($providerPath);

        $this->assertStringNotContainsString('EventServiceProvider::class', $content);
        $this->assertStringContainsString('RouteServiceProvider::class', $content);
    }

    public function test_it_generate_module_when_provider_is_enable_and_route_and_event_providers_are_disable(): void
    {
        $this->app['config']->set('modules.paths.generator.provider.generate', true);
        $this->app['config']->set('modules.paths.generator.route-provider.generate', false);
        $this->app['config']->set('modules.paths.generator.event-provider', ['path' => 'app/Providers', 'generate' => false]);

        $this->artisan('module:make', ['name' => ['Blog']]);

        $providerPath = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue($this->finder->exists($providerPath));
        $this->assertMatchesSnapshot($this->finder->get($providerPath));

        $this->assertFalse($this->finder->exists($this->getModuleAppPath().'/Providers/EventServiceProvider.php'));
        $this->assertFalse($this->finder->exists($this->getModuleAppPath().'/Providers/RouteServiceProvider.php'));

        $content = $this->finder->get($providerPath);

        $this->assertStringNotContainsString('EventServiceProvider::class', $content);
        $this->assertStringNotContainsString('RouteServiceProvider::class', $content);
        $this->assertStringContainsString('protected array $providers = [];', $content);
    }

    public function test_it_generate_module_when_provider_is_disable_and_route_provider_is_disable(): void
    {
        $this->app['config']->set('modules.paths.generator.provider.generate', false);
        $this->app['config']->set('modules.paths.generator.route-provider.generate', false);

        $this->artisan('module:make', ['name' => ['Blog']]);

        $providerPath = $this->getModuleAppPath().'/Providers/BlogServiceProvider.php';
        $this->assertTrue(! $this->finder->exists($providerPath));

        $RouteProviderPath = $this->getModuleAppPath().'/Providers/RouteServiceProvider.php';
        $this->assertTrue(! $this->finder->exists($RouteProviderPath));
        $this->assertFalse($this->finder->exists($this->getModuleAppPath().'/Providers/EventServiceProvider.php'));

        $content = $this->finder->get($this->getModuleBasePath().'/module.json');

        $this->assertStringNotContainsString('Modules\Blog\Providers\BlogServiceProvider', $content);
    }

    public function test_it_can_set_author_details(): void
    {
        $code = $this->artisan(
            'module:make',
            [
                'name' => ['Blog'],
                '--author-name' => 'Joe Blogs',
                '--author-email' => 'user@domain.com',
                '--author-vendor' => 'JoeBlogs',
            ]
        );

        $content = $this->finder->get($this->getModuleBasePath().'/composer.json');

        $this->assertStringContainsString('Joe Blogs', $content);
        $this->assertStringContainsString('user@domain.com', $content);
        $this->assertStringContainsString('JoeBlogs', $content);

        $this->assertSame(0, $code);
    }

    public function test_it_fires_events_when_module_created(): void
    {
        $module_name = 'Blog';
        Event::fake();

        $code = $this->createModule($module_name);

        $this->assertSame(0, $code);

        Event::assertDispatched(sprintf('modules.%s.'.ModuleEvent::CREATING, strtolower($module_name)));
        Event::assertDispatched(sprintf('modules.%s.'.ModuleEvent::CREATED, strtolower($module_name)));
    }

    public function test_it_generates_studly_module_and_fires_created_event_from_kebab_case_name(): void
    {
        Event::fake();

        $code = $this->artisan('module:make', ['name' => ['zz-probe-mod']]);

        $this->assertSame(0, $code);
        $this->assertDirectoryExists(base_path('modules/ZzProbeMod'));
        $this->assertDirectoryDoesNotExist(base_path('modules/zz-probe-mod'));
        $this->assertTrue($this->repository->has('ZzProbeMod'));

        Event::assertDispatched('modules.zzprobemod.'.ModuleEvent::CREATING);
        Event::assertDispatched('modules.zzprobemod.'.ModuleEvent::CREATED);
    }

    public function test_it_fires_events_when_multi_module_created(): void
    {
        Event::fake();

        $modules = [
            'Foo',
            'Bar',
            'Zoo',
        ];

        $code = $this->artisan('module:make', ['name' => $modules]);

        $this->assertSame(0, $code);

        foreach ($modules as $module) {
            Event::assertDispatched(sprintf('modules.%s.'.ModuleEvent::CREATING, strtolower($module)));
            Event::assertDispatched(sprintf('modules.%s.'.ModuleEvent::CREATED, strtolower($module)));
        }
    }

    public function test_it_fails_when_class_generator_paths_are_outside_the_app_folder(): void
    {
        $this->app['config']->set('modules.paths.app_folder', 'domain/');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);
        $output = Artisan::output();

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('Generator paths must be inside paths.app_folder [domain/]', $output);
        $this->assertStringContainsString('Modules\Blog\\', $output);
        $this->assertStringContainsString('model (app/Models)', $output);
        $this->assertStringContainsString('provider (app/Providers)', $output);
        $this->assertStringContainsString('controller (app/Http/Controllers)', $output);
        $this->assertStringContainsString('request (app/Http/Requests)', $output);
        $this->assertStringContainsString('Move these paths under domain/ in config/modules.php:', $output);
        // One offending key per line.
        $this->assertMatchesRegularExpression('#^\s*⇂ model \(app/Models\)\s*$#mu', $output);
        $this->assertMatchesRegularExpression('#^\s*⇂ provider \(app/Providers\)\s*$#mu', $output);
        $this->assertStringNotContainsString('seeder', $output);
        $this->assertStringNotContainsString('routes (', $output);
        $this->assertDirectoryDoesNotExist($this->modulePath);
        $this->assertFalse($this->repository->has('Blog'));
        $statusesFile = $this->activator->getStatusesFilePath();
        $statuses = $this->finder->exists($statusesFile) ? $this->finder->json($statusesFile) : [];
        $this->assertArrayNotHasKey('Blog', $statuses);
    }

    public function test_it_checks_class_generator_paths_with_an_explicit_namespace_or_generation_disabled(): void
    {
        $this->app['config']->set('modules.paths.app_folder', 'domain/');
        $this->moveClassGeneratorPathsTo('domain');
        $this->app['config']->set('modules.paths.generator.model', ['path' => 'app/Models', 'generate' => false]);
        $this->app['config']->set('modules.paths.generator.provider', ['path' => 'app/Providers', 'generate' => true, 'namespace' => 'Providers']);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);
        $output = Artisan::output();

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('model (app/Models)', $output);
        $this->assertStringContainsString('provider (app/Providers)', $output);
        $this->assertStringNotContainsString('controller (', $output);
        $this->assertDirectoryDoesNotExist($this->modulePath);
    }

    public function test_it_does_not_overwrite_an_existing_module_with_force_when_generator_paths_are_outside_the_app_folder(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']]);
        $this->app['config']->set('modules.paths.app_folder', 'domain/');

        $code = $this->artisan('module:make', ['name' => ['Blog'], '--force' => true]);

        $this->assertSame(E_ERROR, $code);
        $this->assertFileExists($this->modulePath.'/app/Providers/BlogServiceProvider.php');
    }

    public function test_it_generates_module_when_class_generator_paths_are_inside_a_custom_app_folder(): void
    {
        $this->app['config']->set('modules.paths.app_folder', 'domain/');
        $this->moveClassGeneratorPathsTo('domain');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        $provider = $this->modulePath.'/domain/Providers/BlogServiceProvider.php';
        $this->assertFileExists($provider);
        $this->assertStringContainsString('namespace Modules\Blog\Providers;', $this->finder->get($provider));
        $this->assertDirectoryDoesNotExist($this->modulePath.'/app');

        $composer = json_decode($this->finder->get($this->modulePath.'/composer.json'), true);
        $this->assertSame('domain/', $composer['autoload']['psr-4']['Modules\\Blog\\']);
    }

    public function test_it_generates_module_in_a_custom_app_folder_without_a_health_generator_path(): void
    {
        // An application config built before the health indicator generator existed: every
        // class generator path it knew is moved under the app folder, "health" is not set.
        $this->app['config']->set('modules.paths.app_folder', 'domain/');
        $this->moveClassGeneratorPathsTo('domain', except: ['health']);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code, Artisan::output());
        $this->assertFileExists($this->modulePath.'/domain/Providers/BlogServiceProvider.php');
    }

    public function test_it_checks_a_configured_health_generator_path(): void
    {
        $this->app['config']->set('modules.paths.app_folder', 'domain/');
        $this->moveClassGeneratorPathsTo('domain');
        $this->app['config']->set('modules.paths.generator.health', ['path' => 'app/Health', 'generate' => false]);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertMatchesRegularExpression('#^\s*⇂ health \(app/Health\)\s*$#mu', Artisan::output());
        $this->assertDirectoryDoesNotExist($this->modulePath);
    }

    public function test_it_fails_when_the_app_folder_is_empty_and_class_generator_paths_keep_the_app_prefix(): void
    {
        // The namespace of "app/Providers" is App\Providers, but the composer.json maps
        // the module namespace to the module root, so PSR-4 looks in App/Providers.
        $this->app['config']->set('modules.paths.app_folder', '');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);
        $output = Artisan::output();

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('Generator paths must match their namespaces, because paths.app_folder is empty', $output);
        $this->assertStringContainsString('Modules\Blog\\', $output);
        $this->assertStringContainsString('drop the app/ prefix', $output);
        $this->assertStringContainsString('app/Providers to Providers', $output);
        $this->assertMatchesRegularExpression('#^\s*⇂ model \(app/Models\)\s*$#mu', $output);
        $this->assertMatchesRegularExpression('#^\s*⇂ provider \(app/Providers\)\s*$#mu', $output);
        $this->assertMatchesRegularExpression('#^\s*⇂ controller \(app/Http/Controllers\)\s*$#mu', $output);
        $this->assertMatchesRegularExpression('#^\s*⇂ request \(app/Http/Requests\)\s*$#mu', $output);
        $this->assertStringNotContainsString('seeder', $output);
        $this->assertDirectoryDoesNotExist($this->modulePath);
        $this->assertFalse($this->repository->has('Blog'));
    }

    public function test_it_fails_when_the_app_folder_is_empty_and_a_class_generator_path_is_not_studly_case(): void
    {
        $this->app['config']->set('modules.paths.app_folder', '');
        $this->moveClassGeneratorPathsTo('');
        $this->app['config']->set('modules.paths.generator.model', ['path' => 'entities', 'generate' => false]);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);
        $output = Artisan::output();

        $this->assertSame(E_ERROR, $code);
        $this->assertMatchesRegularExpression('#^\s*⇂ model \(entities\)\s*$#mu', $output);
        $this->assertStringNotContainsString('provider (', $output);
        $this->assertDirectoryDoesNotExist($this->modulePath);
    }

    public function test_it_generates_module_when_the_app_folder_is_empty_and_class_generator_paths_are_studly_case(): void
    {
        $this->app['config']->set('modules.paths.app_folder', '');
        $this->moveClassGeneratorPathsTo('');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        $provider = $this->modulePath.'/Providers/BlogServiceProvider.php';
        $this->assertFileExists($provider);
        $this->assertStringContainsString('namespace Modules\Blog\Providers;', $this->finder->get($provider));
        $controller = $this->modulePath.'/Http/Controllers/BlogController.php';
        $this->assertFileExists($controller);
        $this->assertStringContainsString('namespace Modules\Blog\Http\Controllers;', $this->finder->get($controller));
        $this->assertDirectoryDoesNotExist($this->modulePath.'/app');

        $composer = json_decode($this->finder->get($this->modulePath.'/composer.json'), true);
        $this->assertSame('', $composer['autoload']['psr-4']['Modules\\Blog\\']);
    }

    public function test_it_does_not_check_generator_paths_when_the_composer_stub_does_not_use_the_app_folder(): void
    {
        // An older published composer.stub that maps the module namespace to the module root.
        $stubsPath = base_path('stubs/legacy-composer-stub');
        $this->finder->ensureDirectoryExists($stubsPath);
        $this->finder->put(
            $stubsPath.'/composer.stub',
            str_replace('"$APP_FOLDER_NAME$"', '""', $this->finder->get(__DIR__.'/../../../src/Commands/stubs/composer.stub'))
        );
        Stub::setBasePath($stubsPath);
        $this->app['config']->set('modules.paths.generator.model', ['path' => 'Entities', 'generate' => true]);
        $this->app['config']->set('modules.paths.generator.controller', ['path' => 'Http/Controllers', 'generate' => true]);

        try {
            $code = $this->artisan('module:make', ['name' => ['Blog']]);
        } finally {
            $this->finder->deleteDirectory($stubsPath);
        }

        $this->assertSame(0, $code);
        $this->assertDirectoryExists($this->modulePath.'/Entities');
        $this->assertFileExists($this->modulePath.'/Http/Controllers/BlogController.php');

        $composer = json_decode($this->finder->get($this->modulePath.'/composer.json'), true);
        $this->assertSame('', $composer['autoload']['psr-4']['Modules\\Blog\\']);
    }

    public function test_it_does_not_check_generator_paths_when_no_composer_json_is_generated(): void
    {
        $files = $this->app['config']->get('modules.stubs.files');
        unset($files['composer']);
        $this->app['config']->set('modules.stubs.files', $files);
        $this->app['config']->set('modules.paths.generator.model', ['path' => 'Entities', 'generate' => true]);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertDirectoryExists($this->modulePath.'/Entities');
        $this->assertFileDoesNotExist($this->modulePath.'/composer.json');
    }

    public function test_it_does_not_check_generator_paths_for_a_plain_module(): void
    {
        $this->app['config']->set('modules.paths.generator.model', ['path' => 'Entities', 'generate' => true]);

        $code = $this->artisan('module:make', ['name' => ['Blog'], '--plain' => true]);

        $this->assertSame(0, $code);
        $this->assertDirectoryExists($this->modulePath.'/Entities');
    }

    /**
     * Move every "app/..." generator path under the given folder ('' for the module root).
     */
    /**
     * @param  list<string>  $except  Generator keys to leave as they are.
     */
    private function moveClassGeneratorPathsTo(string $folder, array $except = []): void
    {
        foreach ($this->app['config']->get('modules.paths.generator') as $key => $config) {
            if (is_array($config) && str_starts_with($config['path'], 'app/') && ! in_array($key, $except, true)) {
                $config['path'] = ltrim($folder.substr($config['path'], strlen('app')), '/');
                $this->app['config']->set("modules.paths.generator.$key", $config);
            }
        }
    }

    public function test_it_fails_without_a_name_in_non_interactive_mode(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Not enough arguments (missing: "name").');

        $this->artisan('module:make', ['--no-interaction' => true]);
    }

    public function test_it_prompts_for_the_name_in_interactive_mode(): void
    {
        $this->mockConsoleOutput = true;

        $this->artisan('module:make')
            ->expectsQuestion('What is the name of the module?', 'Blog')
            ->assertExitCode(0);

        $this->assertDirectoryExists($this->modulePath);
    }

    public static function invalidModuleNames(): array
    {
        return [
            'parent segment' => ['../Evil'],
            'nested path' => ['Evil/Nested'],
            'backslash' => ['..\\Evil'],
            'double dot' => ['Evil..'],
            'empty' => [''],
            'only a space' => [' '],
            'dot' => ['Foo.Bar'],
            'leading digit' => ['1Blog'],
        ];
    }

    #[DataProvider('invalidModuleNames')]
    public function test_it_rejects_module_names_that_are_not_valid_identifiers(string $name): void
    {
        $before = $this->modulesFiles();

        $code = $this->artisan('module:make', ['name' => [$name]]);

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString("The module name [{$name}] is not valid.", Artisan::output());
        $this->assertSame($before, $this->modulesFiles());
        $this->assertDirectoryDoesNotExist(base_path('Evil'));
        $this->assertFileDoesNotExist($this->activator->getStatusesFilePath());
    }

    public static function acceptedModuleNames(): array
    {
        return [
            'kebab' => ['zz-probe-mod', 'ZzProbeMod'],
            'snake' => ['snake_mod', 'SnakeMod'],
            'spaced' => ['Spaced Mod', 'SpacedMod'],
            'with digits' => ['Blog2', 'Blog2'],
        ];
    }

    #[DataProvider('acceptedModuleNames')]
    public function test_it_accepts_names_that_studly_case_to_valid_identifiers(string $name, string $studly): void
    {
        $code = $this->artisan('module:make', ['name' => [$name]]);

        $this->assertSame(0, $code);
        $this->assertFileExists(base_path("modules/{$studly}/module.json"));
    }

    public function test_it_still_creates_valid_modules_next_to_a_rejected_name(): void
    {
        $code = $this->artisan('module:make', ['name' => ['../Evil', 'Blog']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertDirectoryExists($this->modulePath);
        $this->assertDirectoryDoesNotExist(base_path('Evil'));
        $this->assertSame(['Blog' => true], json_decode($this->finder->get($this->activator->getStatusesFilePath()), true));
    }

    /**
     * @return list<string>
     */
    private function modulesFiles(): array
    {
        $modulesPath = base_path('modules');

        if (! $this->finder->isDirectory($modulesPath)) {
            return [];
        }

        return array_map(fn (SplFileInfo $file) => $file->getPathname(), $this->finder->allFiles($modulesPath, true));
    }

    public function test_it_generates_valid_json_and_routes_with_a_nested_module_namespace(): void
    {
        $this->app['config']->set('modules.namespace', 'App\Modules');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        $moduleJson = json_decode($this->finder->get($this->modulePath.'/module.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['App\Modules\Blog\Providers\BlogServiceProvider'], $moduleJson['providers']);

        $composerJson = json_decode($this->finder->get($this->modulePath.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([
            'App\Modules\Blog\\' => 'app/',
            'App\Modules\Blog\Database\Factories\\' => 'database/factories/',
            'App\Modules\Blog\Database\Seeders\\' => 'database/seeders/',
        ], $composerJson['autoload']['psr-4']);
        $this->assertSame(['App\Modules\Blog\Tests\\' => 'tests/'], $composerJson['autoload-dev']['psr-4']);

        foreach (['routes/web', 'routes/api'] as $stub) {
            $routes = $this->finder->get($this->modulePath.'/'.config('modules.stubs.files.'.$stub));

            $this->assertStringContainsString('use App\Modules\Blog\Http\Controllers\BlogController;', $routes);
            $this->assertStringNotContainsString('\\\\', $routes);
        }
    }

    public function test_it_escapes_replacements_by_output_format_in_published_stubs(): void
    {
        $this->app['config']->set('modules.namespace', 'App\Modules');
        $this->app['config']->set('modules.stubs.replacements.views/index', ['MODULE_NAMESPACE', 'STUDLY_NAME']);
        $this->app['config']->set('modules.stubs.replacements.package', ['MODULE_NAMESPACE', 'STUDLY_NAME']);

        $this->finder->ensureDirectoryExists(base_path('custom-stubs/views'));
        $this->finder->put(base_path('custom-stubs/views/index.stub'), '{{-- $MODULE_NAMESPACE$\$STUDLY_NAME$ --}}');
        $this->finder->put(base_path('custom-stubs/package.stub'), '{"namespace": "$MODULE_NAMESPACE$\\\\$STUDLY_NAME$"}');
        Stub::setBasePath(base_path('custom-stubs'));

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        $view = $this->finder->get($this->modulePath.'/'.config('modules.stubs.files.views/index'));
        $this->assertSame('{{-- App\Modules\Blog --}}', $view);

        $package = json_decode($this->finder->get($this->modulePath.'/package.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('App\Modules\Blog', $package['namespace']);
    }

    public function test_it_generates_a_plain_module_with_valid_json_and_no_providers(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog'], '--plain' => true]);

        $this->assertSame(0, $code);

        $content = $this->finder->get($this->modulePath.'/module.json');
        $json = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([], $json['providers']);
        $this->assertSame('Blog', $json['name']);
        $this->assertStringContainsString('    "providers": [],', $content);
    }

    public function test_it_keeps_user_listed_providers_in_a_plain_module(): void
    {
        $this->app['config']->set('modules.paths.generator.provider', ['path' => 'Base/Providers', 'generate' => true]);

        $this->finder->ensureDirectoryExists(base_path('custom-stubs'));
        $this->finder->put(base_path('custom-stubs/json.stub'), <<<'STUB'
{
    "name": "$STUDLY_NAME$",
    "alias": "$LOWER_NAME$",
    "providers": [
        "$MODULE_NAMESPACE$\\$STUDLY_NAME$\\$PROVIDER_NAMESPACE$\\$STUDLY_NAME$ServiceProvider",
        "Acme\\Shared\\SharedServiceProvider"
    ],
    "files": []
}

STUB);
        Stub::setBasePath(base_path('custom-stubs'));

        $code = $this->artisan('module:make', ['name' => ['Blog'], '--plain' => true]);

        $this->assertSame(0, $code);

        $json = json_decode($this->finder->get($this->modulePath.'/module.json'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['Acme\Shared\SharedServiceProvider'], $json['providers']);
    }

    public function test_it_generates_valid_json_with_no_providers_when_provider_generation_is_disabled(): void
    {
        $this->app['config']->set('modules.paths.generator.provider.generate', false);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        $content = $this->finder->get($this->modulePath.'/module.json');
        $json = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([], $json['providers']);
        $this->assertSame('blog', $json['alias']);
    }

    public function test_it_generates_a_module_without_stub_warnings_for_the_default_config(): void
    {
        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);

        $output = Artisan::output();
        $this->assertStringNotContainsString('WARN', $output);
        $this->assertStringNotContainsString('ERROR', $output);
    }

    public function test_it_warns_about_an_unknown_replacement_key_and_still_generates_the_module(): void
    {
        $this->app['config']->set('modules.stubs.replacements.views/index', ['LOWER_NAME', 'NOT_A_REAL_KEY']);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertSame(1, substr_count(
            Artisan::output(),
            'Unknown replacement key [NOT_A_REAL_KEY] for stub [views/index]'
        ));
        $this->assertFileExists($this->modulePath.'/'.config('modules.stubs.files.views/index'));
    }

    public function test_it_warns_about_unreplaced_tokens_in_a_rendered_stub(): void
    {
        $this->app['config']->set('modules.stubs.replacements.views/master', ['STUDLY_NAME', 'KEBAB_NAME']);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(0, $code);
        $this->assertStringContainsString(
            'Stub [views/master] still contains unreplaced tokens: $LOWER_NAME$',
            Artisan::output()
        );
    }

    public function test_it_fails_without_writing_when_a_custom_replacement_renders_invalid_composer_json(): void
    {
        $this->useQuotedReplacementFor('composer', 'VENDOR');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);
        $output = Artisan::output();

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('Stub [composer] renders invalid JSON for [composer.json]: Syntax error.', $output);
        $this->assertStringContainsString('ReplacementKeyCommand', $output);
        $this->assertStringContainsString('must be JSON-escaped', $output);
        $this->assertStringContainsString('Module [Blog] was not created.', $output);
        $this->assertModuleWasNotCreated('Blog');
    }

    public function test_it_fails_without_writing_when_a_custom_replacement_renders_invalid_module_json(): void
    {
        $this->useQuotedReplacementFor('json', 'LOWER_NAME');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);
        $output = Artisan::output();

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('Stub [json] renders invalid JSON for [module.json]: Syntax error.', $output);
        $this->assertModuleWasNotCreated('Blog');
    }

    public function test_it_fails_without_writing_for_a_plain_module_with_an_invalid_json_stub(): void
    {
        $this->useQuotedReplacementFor('json', 'LOWER_NAME');

        $code = $this->artisan('module:make', ['name' => ['Blog'], '--plain' => true]);

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('Stub [json] renders invalid JSON for [module.json]', Artisan::output());
        $this->assertModuleWasNotCreated('Blog');
    }

    public function test_it_leaves_an_existing_module_untouched_with_force_when_a_json_stub_is_invalid(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']]);
        $composer = $this->finder->get($this->modulePath.'/composer.json');
        $moduleJson = $this->finder->get($this->modulePath.'/module.json');

        $this->useQuotedReplacementFor('composer', 'VENDOR');
        $code = $this->artisan('module:make', ['name' => ['Blog'], '--force' => true]);

        $this->assertSame(E_ERROR, $code);
        $output = Artisan::output();
        $this->assertStringContainsString('Stub [composer] renders invalid JSON', $output);
        $this->assertStringContainsString('Module [Blog] was not overwritten.', $output);
        $this->assertStringNotContainsString('was not created', $output);
        $this->assertSame($composer, $this->finder->get($this->modulePath.'/composer.json'));
        $this->assertSame($moduleJson, $this->finder->get($this->modulePath.'/module.json'));
        $this->assertFileExists($this->getModuleAppPath().'/Providers/BlogServiceProvider.php');
        $this->assertTrue($this->repository->has('Blog'));
    }

    public function test_it_does_not_fire_the_creating_event_when_a_json_stub_is_invalid(): void
    {
        Event::fake();
        $this->useQuotedReplacementFor('composer', 'VENDOR');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(E_ERROR, $code);
        Event::assertNotDispatched('modules.blog.'.ModuleEvent::CREATING);
    }

    public function test_it_does_not_run_composer_dump_autoload_when_no_module_was_generated(): void
    {
        Process::fake();
        $this->useQuotedReplacementFor('composer', 'VENDOR');

        $code = $this->artisan('module:make', ['name' => ['Blog']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertStringNotContainsString('composer dump-autoload failed', Artisan::output());
        Process::assertNothingRan();
    }

    public function test_it_runs_composer_dump_autoload_when_at_least_one_module_was_generated(): void
    {
        Process::fake();

        $code = $this->artisan('module:make', ['name' => ['Blog', '../Evil']]);

        $this->assertSame(E_ERROR, $code);
        $this->assertTrue($this->repository->has('Blog'));
        Process::assertRan('composer dump-autoload');
    }

    public function test_it_fails_when_composer_dump_autoload_fails(): void
    {
        Process::fake([
            '*dump-autoload*' => Process::result(
                errorOutput: "\nIn JsonFile.php line 382:\n\n  \"./Modules/Blog/composer.json\" does not contain valid JSON\n  Parse error on line 2\n\n\ndump-autoload [-o|--optimize] [-a|--classmap-authoritative] [--dev] [--no-dev]\n\n",
                exitCode: 1,
            ),
        ]);

        $code = $this->artisan('module:make', ['name' => ['Blog']]);
        $output = Artisan::output();

        $this->assertSame(E_ERROR, $code);
        $this->assertStringContainsString('composer dump-autoload failed.', $output);
        // Composer's own lines are kept, one per line, without the trailing usage synopsis.
        $this->assertStringContainsString("In JsonFile.php line 382:\n\n  \"./Modules/Blog/composer.json\" does not contain valid JSON\n  Parse error on line 2\n", $output);
        $this->assertStringNotContainsString('[-o|--optimize]', $output);
        $this->assertStringContainsString('run [composer dump-autoload]', $output);
        Process::assertRan('composer dump-autoload');
    }

    /**
     * Map the given token of a stub to QuotedValueReplacement, which returns an unescaped `"`.
     */
    private function useQuotedReplacementFor(string $stub, string $key): void
    {
        $keys = array_values(array_diff(config("modules.stubs.replacements.$stub"), [$key]));
        $this->app['config']->set("modules.stubs.replacements.$stub", $keys + [$key => QuotedValueReplacement::class]);
    }

    private function assertModuleWasNotCreated(string $name): void
    {
        $this->assertDirectoryDoesNotExist(base_path("modules/$name"));
        $this->assertFalse($this->repository->has($name));

        $statusesFile = $this->activator->getStatusesFilePath();
        $statuses = $this->finder->exists($statusesFile) ? $this->finder->json($statusesFile) : [];
        $this->assertArrayNotHasKey($name, $statuses);
    }

    /**
     * Write a module folder the repository cannot find by its folder name, with a file to keep.
     */
    private function writeModuleFolder(string $folder, string $moduleJson): void
    {
        $directory = base_path('modules/'.$folder);
        $this->beforeApplicationDestroyed(fn () => $this->finder->deleteDirectory($directory));

        $this->finder->ensureDirectoryExists($directory);
        $this->finder->put($directory.'/module.json', $moduleJson);
        $this->finder->put($directory.'/notes.txt', 'kept');
        $this->repository->resetModules();
    }
}
