<?php

namespace Nwidart\Modules\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Event;
use Nwidart\Modules\Collection;
use Nwidart\Modules\Constants\ModuleEvent;
use Nwidart\Modules\Contracts\ActivatorInterface;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Exceptions\InvalidAssetPath;
use Nwidart\Modules\Exceptions\ModuleNotFoundException;
use Nwidart\Modules\Laravel\LaravelFileRepository;
use Nwidart\Modules\Module;

class LaravelFileRepositoryTest extends BaseTestCase
{
    /**
     * @var LaravelFileRepository
     */
    private $repository;

    /**
     * @var ActivatorInterface
     */
    private $activator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new LaravelFileRepository($this->app);
        $this->activator = $this->app[ActivatorInterface::class];
    }

    protected function tearDown(): void
    {
        $this->activator->reset();
        $this->artisan('module:delete', ['--all' => true, '--force' => true]);
        parent::tearDown();
    }

    public function test_it_adds_location_to_paths(): void
    {
        $this->repository->addLocation('some/path');

        $paths = $this->repository->getPaths();
        $this->assertCount(1, $paths);
        $this->assertEquals('some/path', $paths[0]);
    }

    public function test_it_returns_a_collection(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->assertInstanceOf(Collection::class, $this->repository->toCollection());
        $this->assertInstanceOf(Collection::class, $this->repository->collections());
    }

    public function test_it_returns_all_enabled_modules(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->assertCount(0, $this->repository->getByStatus(true));
        $this->assertCount(0, $this->repository->allEnabled());
    }

    public function test_it_returns_all_disabled_modules(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->assertCount(2, $this->repository->getByStatus(false));
        $this->assertCount(2, $this->repository->allDisabled());
    }

    public function test_it_counts_all_modules(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->assertEquals(2, $this->repository->count());
    }

    public function test_it_finds_a_module(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->assertInstanceOf(Module::class, $this->repository->find('recipe'));
    }

    public function test_it_finds_a_module_by_the_kebab_or_snake_name_it_was_made_with(): void
    {
        $this->createModule('zz-probe-mod');

        $this->assertSame('ZzProbeMod', $this->repository->find('ZzProbeMod')?->getName());
        $this->assertSame('ZzProbeMod', $this->repository->find('zzprobemod')?->getName());
        $this->assertSame('ZzProbeMod', $this->repository->find('zz-probe-mod')?->getName());
        $this->assertSame('ZzProbeMod', $this->repository->find('zz_probe_mod')?->getName());
        $this->assertSame('ZzProbeMod', $this->repository->findOrFail('zz-probe-mod')->getName());
        $this->assertTrue($this->repository->has('zz-probe-mod'));
        $this->assertNull($this->repository->find('zz-other-mod'));
        $this->assertFalse($this->repository->has('zz-other-mod'));
    }

    public function test_an_exact_module_name_match_wins_over_the_studly_fallback(): void
    {
        $this->createModule('BlogPost');

        $location = sys_get_temp_dir().'/laravel-modules-'.uniqid();
        $this->app['files']->ensureDirectoryExists($location.'/blog-post');
        $this->app['files']->put($location.'/blog-post/module.json', json_encode(['name' => 'blog-post']));
        $this->beforeApplicationDestroyed(fn () => $this->app['files']->deleteDirectory($location));
        $this->repository->addLocation($location);

        $this->assertSame('blog-post', $this->repository->find('blog-post')?->getName());
        $this->assertSame('BlogPost', $this->repository->find('BlogPost')?->getName());
        $this->assertSame('BlogPost', $this->repository->find('blog_post')?->getName());
    }

    public function test_it_keeps_the_scanned_modules_until_they_are_reset(): void
    {
        $files = $this->app['files'];
        $location = sys_get_temp_dir().'/laravel-modules-'.uniqid();
        $files->ensureDirectoryExists($location.'/Shop');
        $files->put($location.'/Shop/module.json', json_encode(['name' => 'Shop']));
        $this->beforeApplicationDestroyed(fn () => $files->deleteDirectory($location));
        $this->repository->addLocation($location);

        $this->assertTrue($this->repository->has('Shop'));

        // Rename the module on disk without going through the repository.
        $files->put($location.'/Shop/module.json', json_encode(['name' => 'Store']));

        $this->assertTrue($this->repository->has('Shop'));
        $this->assertFalse($this->repository->has('Store'));
        $this->assertTrue((new LaravelFileRepository($this->app))->addLocation($location)->has('Store'));

        $this->repository->resetModules();

        $this->assertFalse($this->repository->has('Shop'));
        $this->assertTrue($this->repository->has('Store'));
    }

    public function test_a_missed_lookup_scans_again_when_the_modules_path_changed(): void
    {
        $files = $this->app['files'];
        $location = sys_get_temp_dir().'/laravel-modules-'.uniqid();
        $files->ensureDirectoryExists($location.'/Shop');
        $files->put($location.'/Shop/module.json', json_encode(['name' => 'Shop']));
        $this->beforeApplicationDestroyed(fn () => $files->deleteDirectory($location));

        $this->assertFalse($this->repository->has('Shop'));

        $this->app['config']->set('modules.paths.modules', $location);

        $this->assertTrue($this->repository->has('Shop'));
        $this->assertArrayHasKey('shop', $this->repository->all());
    }

    public function test_it_sees_modules_made_changed_and_deleted_in_the_same_application(): void
    {
        $repository = $this->app[RepositoryInterface::class];
        $this->assertFalse($repository->has('Blog'));
        $this->assertFalse($repository->has('Plain'));

        $this->artisan('module:make', ['name' => ['Blog']]);
        $this->artisan('module:make', ['name' => ['Plain'], '--plain' => true]);

        $this->assertTrue($repository->has('Blog'));
        $this->assertTrue($repository->has('Plain'));

        $this->artisan('module:disable', ['module' => 'Blog']);
        $this->assertTrue($repository->isDisabled('Blog'));

        $this->artisan('module:enable', ['module' => 'Blog']);
        $this->assertTrue($repository->isEnabled('Blog'));

        $this->artisan('module:delete', ['module' => 'Blog', '--force' => true]);
        $this->assertFalse($repository->has('Blog'));

        $repository->delete('Plain');
        $this->assertFalse($repository->has('Plain'));
    }

    public function test_it_find_or_fail_throws_exception_if_module_not_found(): void
    {
        $this->expectException(ModuleNotFoundException::class);

        $this->repository->findOrFail('something');
    }

    public function test_it_finds_the_module_asset_path(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid/Recipe');
        $assetPath = $this->repository->assetPath('recipe');

        $this->assertEquals(public_path('modules/recipe'), $assetPath);
    }

    public function test_it_gets_the_used_storage_path(): void
    {
        $path = $this->repository->getUsedStoragePath();

        $this->assertEquals(storage_path('app/modules/modules.used'), $path);
    }

    public function test_it_sets_used_module(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->repository->setUsed('Recipe');

        $this->assertEquals('Recipe', $this->repository->getUsedNow());
    }

    public function test_it_returns_the_used_module_name_as_a_string(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');
        $this->repository->setUsed('recipe');

        $used = $this->repository->getUsedNow();

        $this->assertIsString($used);
        $this->assertSame('Recipe', $used);
    }

    public function test_it_fires_the_unused_event_on_the_module_it_forgets(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');
        $this->repository->setUsed('Recipe');
        Event::fake();

        $this->repository->forgetUsed();

        $this->assertFileDoesNotExist(storage_path('app/modules/modules.used'));
        Event::assertDispatched(
            'modules.recipe.'.ModuleEvent::UNUSED,
            fn (string $event, array $payload): bool => $payload[0] instanceof Module && $payload[0]->getName() === 'Recipe'
        );
    }

    public function test_it_fires_no_unused_event_when_no_module_or_a_missing_module_is_used(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');
        Event::fake();

        $this->repository->forgetUsed();

        $this->repository->getFiles()->put($this->repository->getUsedStoragePath(), 'Ghost');
        $this->repository->forgetUsed();

        $this->assertFileDoesNotExist(storage_path('app/modules/modules.used'));
        Event::assertNothingDispatched();
    }

    public function test_it_returns_laravel_filesystem(): void
    {
        $this->assertInstanceOf(Filesystem::class, $this->repository->getFiles());
    }

    public function test_it_gets_the_assets_path(): void
    {
        $this->assertEquals(public_path('modules'), $this->repository->getAssetsPath());
    }

    public function test_it_gets_a_specific_module_asset(): void
    {
        $path = $this->repository->asset('recipe:test.js');

        $this->assertEquals('//localhost/modules/recipe/test.js', $path);
    }

    public function test_it_keeps_the_asset_path_after_a_second_colon(): void
    {
        $path = $this->repository->asset('recipe:img/a:b.png');

        $this->assertSame('//localhost/modules/recipe/img/a:b.png', $path);
    }

    public function test_it_throws_exception_if_module_is_omitted(): void
    {
        $this->expectException(InvalidAssetPath::class);
        $this->expectExceptionMessage('Module name was not specified in asset [test.js].');

        $this->repository->asset('test.js');
    }

    public function test_it_can_detect_if_module_is_active(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->repository->enable('Recipe');

        $this->assertTrue($this->repository->isEnabled('Recipe'));
    }

    public function test_it_can_detect_if_module_is_inactive(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->repository->isDisabled('Recipe');

        $this->assertTrue($this->repository->isDisabled('Recipe'));
    }

    public function test_it_can_get_and_set_the_stubs_path(): void
    {
        $this->repository->setStubPath('some/stub/path');

        $this->assertEquals('some/stub/path', $this->repository->getStubPath());
    }

    public function test_it_gets_the_configured_stubs_path_if_enabled(): void
    {
        $this->app['config']->set('modules.stubs.enabled', true);

        $this->assertEquals(base_path('vendor/nwidart/laravel-modules/src/Commands/stubs'), $this->repository->getStubPath());
    }

    public function test_it_returns_default_stub_path(): void
    {
        $this->assertNull($this->repository->getStubPath());
    }

    public function test_it_can_disabled_a_module(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->repository->disable('Recipe');

        $this->assertTrue($this->repository->isDisabled('Recipe'));
    }

    public function test_it_can_enable_a_module(): void
    {
        $this->repository->addLocation(__DIR__.'/stubs/valid');

        $this->repository->enable('Recipe');

        $this->assertTrue($this->repository->isEnabled('Recipe'));
    }

    public function test_it_can_delete_a_module(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']]);

        $this->repository->delete('Blog');

        $this->assertFalse(is_dir(base_path('modules/Blog')));
    }

    public function test_it_can_register_macros(): void
    {
        Module::macro('registeredMacro', function (): void {});

        $this->assertTrue(Module::hasMacro('registeredMacro'));
    }

    public function test_it_does_not_have_unregistered_macros(): void
    {
        $this->assertFalse(Module::hasMacro('unregisteredMacro'));
    }

    public function test_it_calls_macros_on_modules(): void
    {
        Module::macro('getReverseName', function (): string {
            return strrev($this->getLowerName());
        });

        $this->repository->addLocation(__DIR__.'/stubs/valid');
        $module = $this->repository->find('recipe');

        $this->assertEquals('epicer', $module->getReverseName());
    }
}
