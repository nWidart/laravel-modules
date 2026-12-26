<?php

namespace Nwidart\Modules\Tests;

use Illuminate\Filesystem\Filesystem;
use Nwidart\Modules\Contracts\ActivatorInterface;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Exceptions\InvalidJsonException;
use Nwidart\Modules\Laravel\LaravelFileRepository;
use Nwidart\Modules\ModuleManifest;
use Nwidart\Modules\Support\ModuleMetadataCache;

final class ModuleMetadataCacheTest extends BaseTestCase
{
    private string $root;

    private string $path;

    private ActivatorInterface $activator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/module-cache-'.uniqid();
        mkdir($this->root);
        $this->path = $this->root.'/metadata.cache';
        $this->app->instance(ModuleMetadataCache::class, new ModuleMetadataCache($this->path, true));
        $this->activator = $this->app[ActivatorInterface::class];
        $this->repository();
    }

    protected function tearDown(): void
    {
        $this->app['files']->deleteDirectory($this->root);
        $this->activator->reset();
        parent::tearDown();
    }

    private function repository(): LaravelFileRepository
    {
        $repository = new LaravelFileRepository($this->app, $this->root.'/main');
        $this->app->instance(RepositoryInterface::class, $repository);

        return $repository;
    }

    private function manifest(LaravelFileRepository $repository): ModuleManifest
    {
        return new ModuleManifest($this->app['files'], $repository->getScanPaths(), '', $this->activator);
    }

    private function putModule(string $folder, array|string $data): void
    {
        $this->app['files']->ensureDirectoryExists($this->root.'/'.$folder);
        file_put_contents($this->root.'/'.$folder.'/module.json', is_string($data) ? $data : json_encode($data));
    }

    public function test_cache_hit_skips_globs_and_reads_but_keeps_path_order_identity_and_live_activation(): void
    {
        $this->putModule('main/A', ['name' => 'Blog', 'providers' => ['First']]);
        $this->putModule('main/B', ['name' => 'Shop', 'providers' => ['Shop'], 'aliases' => ['Key' => 'Shop'], 'priority' => 1]);
        $this->putModule('extra/C', ['name' => 'blog', 'providers' => ['Last'], 'aliases' => ['Key' => 'Blog'], 'priority' => 2]);
        config(['modules.scan.enabled' => true, 'modules.scan.paths' => [$this->root.'/main/*', $this->root.'/extra']]);
        $this->assertSame(0, $this->artisan('module:cache'));

        $files = new class extends Filesystem
        {
            public function glob($pattern, $flags = 0)
            {
                throw new \LogicException('Unexpected glob');
            }

            public function json($path, $flags = 0, $lock = false)
            {
                throw new \LogicException('Unexpected JSON read');
            }
        };
        $this->app->instance('files', $files);
        $this->activator->setActiveByName('Blog', true);
        $this->activator->setActiveByName('Shop', true);
        $repository = $this->repository();
        $entries = $repository->getModuleJsonFiles();
        $this->assertCount(5, $entries);
        $this->assertSame($entries[0]['json'], $entries[2]['json']);
        $this->assertSame($this->root.'/extra/C', $repository->find('Blog')->getPath());
        $manifest = $this->manifest($repository);
        $this->assertSame(['Shop', 'Last'], $manifest->getProviders());
        $this->assertSame(['Key' => 'Blog'], $manifest->getAliases());
        $this->activator->setActiveByName('Blog', false);
        $this->assertSame(['Shop'], $this->manifest($this->repository())->getProviders());
    }

    public function test_reset_refreshes_providers_and_rebuild_ignores_old_scan(): void
    {
        $this->putModule('main/A', ['name' => 'A', 'providers' => ['Old']]);
        $this->activator->setActiveByName('A', true);
        $this->artisan('module:cache');
        $repository = $this->repository();
        $manifest = $this->manifest($repository);
        $this->assertSame(['Old'], $manifest->getProviders());
        $this->putModule('main/A', ['name' => 'A', 'providers' => ['New']]);
        $repository->resetModules();
        $this->assertSame(['New'], $manifest->getProviders());
        $this->putModule('main/B', ['name' => 'B']);
        $this->artisan('module:cache');
        $this->assertSame(['a', 'b'], array_keys($this->repository()->all()));
        $this->assertSame(0, $this->artisan('module:cache', ['--clear' => true]));
        $this->assertFileDoesNotExist($this->path);
        $this->assertSame(0, $this->artisan('module:cache', ['--clear' => true]));
    }

    public function test_path_changes_corruption_and_console_use_fresh_files(): void
    {
        $this->artisan('module:cache');
        $this->putModule('main/A', ['name' => 'A']);
        $this->putModule('other/B', ['name' => 'B']);
        $this->assertSame([], $this->repository()->all());
        $this->assertSame(['b', 'a'], array_keys($this->repository()->addLocation($this->root.'/other')->all()));
        $this->assertNull((new ModuleMetadataCache($this->path, false))->read($this->repository()->getScanPaths()));
        file_put_contents($this->path, 'truncated');
        $this->assertSame(['a'], array_keys($this->repository()->all()));
    }

    public function test_broken_diagnostics_and_live_provider_checks_survive_caching(): void
    {
        config(['modules.skip_broken_modules' => true]);
        $this->putModule('main/Bad', '{');
        $this->putModule('main/Missing', ['name' => 'Missing', 'providers' => ['NoSuchClass']]);
        $this->artisan('module:cache');
        $this->activator->setActiveByName('Missing', true);
        $repository = $this->repository();
        $this->assertSame([], $this->manifest($repository)->getProviders());
        $this->assertArrayHasKey('Bad', $repository->getBrokenModules());
        $this->assertArrayHasKey('Missing', $repository->getBrokenModules());
        config(['modules.skip_broken_modules' => false]);
        $this->expectException(InvalidJsonException::class);
        $this->repository()->all();
    }

    public function test_make_surface_and_update_invalidate_but_dry_runs_do_not(): void
    {
        $this->artisan('module:cache');
        $options = ['name' => ['Blog'], '--plain' => true];
        $this->assertSame(0, $this->artisan('module:make', $options + ['--dry-run' => true]));
        $this->assertFileExists($this->path);
        $this->assertSame(0, $this->artisan('module:make', $options));
        $this->assertFileDoesNotExist($this->path);

        $this->artisan('module:cache');
        $this->assertFileExists($this->path);
        $this->assertSame(0, $this->artisan('module:surface', ['module' => 'Blog', '--set' => true]));
        $this->assertFileDoesNotExist($this->path);

        $this->artisan('module:cache');
        $this->assertFileExists($this->path);
        file_put_contents($this->root.'/main/Blog/composer.json', '{}');
        $cwd = getcwd();
        try {
            $this->repository()->update('Blog');
        } finally {
            chdir($cwd);
        }
        $this->assertFileDoesNotExist($this->path);
    }

    public function test_relative_patterns_require_the_same_working_directory(): void
    {
        $cache = $this->app[ModuleMetadataCache::class];
        $cache->write(['relative/*'], []);
        $this->assertSame([], $cache->read(['relative/*']));
        $cwd = getcwd();
        try {
            chdir($this->root);
            $this->assertNull($cache->read(['relative/*']));
        } finally {
            chdir($cwd);
        }
    }

    public function test_failed_build_preserves_previous_snapshot_and_writes_invalidate_it(): void
    {
        $this->putModule('main/A', ['name' => 'A']);
        $this->artisan('module:cache');
        $before = file_get_contents($this->path);
        $this->putModule('main/A', '{');
        try {
            $this->repository()->cacheMetadata($this->app[ModuleMetadataCache::class]);
            $this->fail('Invalid JSON should fail the build.');
        } catch (InvalidJsonException) {
            $this->assertSame($before, file_get_contents($this->path));
        }
        $this->repository()->find('A')->json()->update(['priority' => 4]);
        $this->assertFileDoesNotExist($this->path);
        $this->artisan('module:cache');
        $this->repository()->delete('A');
        $this->assertFileDoesNotExist($this->path);
        $this->assertSame([], $this->repository()->all());
    }
}
